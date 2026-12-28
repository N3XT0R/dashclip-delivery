<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enum\Video\UploadFailureEnum;
use App\Exceptions\Video\UploadRefusedException;
use App\Http\Middleware\Api\SpeakTusProtocol;
use App\Http\Requests\Api\V1\StoreUploadRequest;
use App\Http\Resources\Api\V1\UploadSessionResource;
use App\Models\UploadSession;
use App\Repository\UploadSessionRepository;
use App\Services\Video\ResumableUploadService;
use App\Support\VideoUploadLimit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OpenApi\Attributes as OA;

/**
 * Resumable uploads following the tus protocol 1.0.0 with its extensions creation, expiration and
 * termination, so existing client libraries work.
 */
class UploadController extends ApiController
{
    private const string PATH = '/api/v1/uploads';
    private const string PATH_UPLOAD = '/api/v1/uploads/{upload}';
    private const string SCHEMA_UPLOAD = '#/components/schemas/Upload';
    private const string RESPONSE_NOT_FOUND = 'Upload not found, expired or not opened by the user';
    private const string RESPONSE_VERSION = 'The client asked for a tus version other than 1.0.0';
    private const string CONTENT_TYPE = 'application/offset+octet-stream';

    public function __construct(
        private readonly UploadSessionRepository $sessions,
        private readonly ResumableUploadService $uploads,
    ) {
    }

    #[OA\Options(
        path: self::PATH,
        description: 'Tells a tus client which protocol version, extensions and maximum file size the '
            . 'server supports, in the headers `Tus-Version`, `Tus-Extension` and `Tus-Max-Size`. Needs no token.',
        summary: 'Read the upload capabilities',
        tags: ['Uploads'],
        responses: [new OA\Response(response: 204, description: 'Capabilities in the headers')],
    )]
    public function options(): Response
    {
        return response()->noContent()->withHeaders([
            'Tus-Version' => SpeakTusProtocol::VERSION,
            'Tus-Extension' => 'creation,expiration,termination',
            'Tus-Max-Size' => VideoUploadLimit::bytes(),
        ]);
    }

    #[OA\Post(
        path: self::PATH,
        description: 'Opens an upload that can be continued after a dropped connection, following the '
            . 'tus protocol 1.0.0. `Upload-Metadata` carries `filename`, `start_sec`, `end_sec` and optionally '
            . '`sha256`, each followed by a space and its Base64 value and separated by commas. Send the parts '
            . 'to the URL in `Location` afterwards. With `sha256` a repeated attempt returns the earlier upload '
            . 'of the same user with status 200 instead of opening a second one, and the finished file is '
            . 'checked against it. Returns 409 when the user already has five unfinished uploads. An upload '
            . 'expires 24 hours after its last part.',
        summary: 'Open a resumable upload',
        security: [['oauth2' => ['videos:write']], ['bearerAuth' => []]],
        tags: ['Uploads'],
        parameters: [
            new OA\Parameter(
                name: 'Upload-Length',
                description: 'Size of the whole file in bytes',
                in: 'header',
                required: true,
                schema: new OA\Schema(type: 'integer', minimum: 1),
            ),
            new OA\Parameter(
                name: 'Upload-Metadata',
                in: 'header',
                required: true,
                schema: new OA\Schema(type: 'string'),
                example: 'filename ZGFzaGNhbS5tcDQ=,start_sec MA==,end_sec MzA=',
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The earlier upload of the same file',
                content: new OA\JsonContent(ref: self::SCHEMA_UPLOAD),
            ),
            new OA\Response(
                response: 201,
                description: 'Upload opened, its URL is in the `Location` header',
                content: new OA\JsonContent(ref: self::SCHEMA_UPLOAD),
            ),
            new OA\Response(ref: '#/components/responses/Unauthorized', response: 401),
            new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
            new OA\Response(response: 409, description: 'Too many unfinished uploads'),
            new OA\Response(response: 412, description: self::RESPONSE_VERSION),
            new OA\Response(ref: '#/components/responses/ValidationFailed', response: 422),
        ],
    )]
    public function store(StoreUploadRequest $request): JsonResponse
    {
        try {
            $session = $this->uploads->open($this->apiUser($request), $request->validated());
        } catch (UploadRefusedException $exception) {
            $this->refuse($exception);
        }

        return $this->describe($session, $request)
            ->setStatusCode($session->wasRecentlyCreated ? Response::HTTP_CREATED : Response::HTTP_OK)
            ->header('Location', route('api.v1.uploads.show', ['upload' => $session->uuid]));
    }

    #[OA\Get(
        path: self::PATH_UPLOAD,
        description: 'Returns how much of an upload of the authenticated user has arrived. A client asks this '
            . 'after a dropped connection and continues at `offset`. The same address answers `HEAD` '
            . 'requests, as the tus protocol expects, with the headers `Upload-Offset`, `Upload-Length` and '
            . '`Upload-Expires`. Once the file is complete, `video_id` names the created video.',
        summary: 'Read the progress of an upload',
        security: [['oauth2' => ['videos:write']], ['bearerAuth' => []]],
        tags: ['Uploads'],
        parameters: [
            new OA\Parameter(
                name: 'upload',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string', format: 'uuid'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The upload',
                content: new OA\JsonContent(ref: self::SCHEMA_UPLOAD),
            ),
            new OA\Response(ref: '#/components/responses/Unauthorized', response: 401),
            new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
            new OA\Response(response: 404, description: self::RESPONSE_NOT_FOUND),
            new OA\Response(response: 412, description: self::RESPONSE_VERSION),
        ],
    )]
    public function show(Request $request, string $upload): JsonResponse
    {
        return $this->describe($this->session($request, $upload), $request);
    }

    #[OA\Patch(
        path: self::PATH_UPLOAD,
        description: 'Appends the request body to the upload at `Upload-Offset` and returns the new offset in '
            . 'the header of the same name. The part with the last byte creates the video and its first clip '
            . 'and queues it for the same processing as every other upload; the header `Upload-Video` then '
            . 'holds the URL of the video. Returns 409 when the offset is not the stored one, 413 when '
            . 'the part is longer than the rest of the file, 415 for another content type and 423 while another '
            . 'request writes to the same upload. Returns 422 and discards the upload when the finished file is '
            . 'no supported video or does not match the announced checksum. Keep a part below the size limit '
            . 'of the web server.',
        summary: 'Send a part of the file',
        security: [['oauth2' => ['videos:write']], ['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: self::CONTENT_TYPE,
                schema: new OA\Schema(type: 'string', format: 'binary'),
            ),
        ),
        tags: ['Uploads'],
        parameters: [
            new OA\Parameter(
                name: 'upload',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string', format: 'uuid'),
            ),
            new OA\Parameter(
                name: 'Upload-Offset',
                description: 'Number of bytes already stored',
                in: 'header',
                required: true,
                schema: new OA\Schema(type: 'integer', minimum: 0),
            ),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Part stored'),
            new OA\Response(ref: '#/components/responses/Unauthorized', response: 401),
            new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
            new OA\Response(response: 404, description: self::RESPONSE_NOT_FOUND),
            new OA\Response(response: 409, description: 'Wrong offset'),
            new OA\Response(response: 412, description: self::RESPONSE_VERSION),
            new OA\Response(response: 413, description: 'The part is too long'),
            new OA\Response(response: 415, description: 'Wrong content type'),
            new OA\Response(response: 422, description: 'Finished file not accepted, upload discarded'),
            new OA\Response(response: 423, description: 'Another request writes to this upload'),
        ],
    )]
    public function update(Request $request, string $upload): Response
    {
        $session = $this->session($request, $upload);
        abort_unless(
            $request->header('Content-Type') === self::CONTENT_TYPE,
            Response::HTTP_UNSUPPORTED_MEDIA_TYPE,
            'Send the part as ' . self::CONTENT_TYPE . '.',
        );
        $offset = (string) $request->header('Upload-Offset');
        abort_unless(ctype_digit($offset), Response::HTTP_BAD_REQUEST, 'The header Upload-Offset is missing.');

        try {
            $session = $this->uploads->append($session, (int) $offset, $request->getContent(true));
        } catch (UploadRefusedException $exception) {
            $this->refuse($exception);
        }

        return $this->noContent()->withHeaders($this->headers($session));
    }

    #[OA\Delete(
        path: self::PATH_UPLOAD,
        description: 'Cancels an upload of the authenticated user and removes the parts received so far. A '
            . 'video that was already created from it stays. Returns 423 while a part is being written.',
        summary: 'Cancel an upload',
        security: [['oauth2' => ['videos:write']], ['bearerAuth' => []]],
        tags: ['Uploads'],
        parameters: [
            new OA\Parameter(
                name: 'upload',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string', format: 'uuid'),
            ),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Upload cancelled'),
            new OA\Response(ref: '#/components/responses/Unauthorized', response: 401),
            new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
            new OA\Response(response: 404, description: self::RESPONSE_NOT_FOUND),
            new OA\Response(response: 412, description: self::RESPONSE_VERSION),
            new OA\Response(response: 423, description: 'Another request writes to this upload'),
        ],
    )]
    public function destroy(Request $request, string $upload): Response
    {
        try {
            $this->uploads->cancel($this->session($request, $upload));
        } catch (UploadRefusedException $exception) {
            $this->refuse($exception);
        }

        return $this->noContent();
    }

    private function session(Request $request, string $upload): UploadSession
    {
        return $this->sessions->findForUser($this->apiUser($request), $upload)
            ?? abort(Response::HTTP_NOT_FOUND, self::RESPONSE_NOT_FOUND . '.');
    }

    private function describe(UploadSession $session, Request $request): JsonResponse
    {
        return (new UploadSessionResource($session))->response($request)->withHeaders($this->headers($session));
    }

    /**
     * @return array<string, int|string>
     */
    private function headers(UploadSession $session): array
    {
        return array_filter([
            'Cache-Control' => 'no-store',
            'Upload-Offset' => $session->received_bytes,
            'Upload-Length' => $session->total_bytes,
            'Upload-Expires' => $session->expires_at->toRfc7231String(),
            'Upload-Video' => $session->video_id === null
                ? null
                : route('api.v1.videos.show', ['video' => $session->video_id]),
        ], static fn (int|string|null $value): bool => $value !== null);
    }

    private function refuse(UploadRefusedException $exception): never
    {
        abort(match ($exception->reason) {
            UploadFailureEnum::TooManyOpen, UploadFailureEnum::WrongOffset => Response::HTTP_CONFLICT,
            UploadFailureEnum::Busy => Response::HTTP_LOCKED,
            UploadFailureEnum::TooLong => Response::HTTP_REQUEST_ENTITY_TOO_LARGE,
            UploadFailureEnum::WrongContent, UploadFailureEnum::NoVideo => Response::HTTP_UNPROCESSABLE_ENTITY,
        }, $exception->getMessage());
    }
}
