# Domänenmodell

Ein Angebot heißt im Code `Assignment`: ein Video, das einem Kanal in einem Lauf (`Batch`) angeboten
wird.

## Kern: Videos, Kanäle und Angebote

```mermaid
classDiagram
    direction LR

    class Video {
        +id
        +hash
        +original_name
        +path
        +disk
        +processing_status: ProcessingStatusEnum
        +team_id
        +deleted_at
    }
    class Clip {
        +start_sec
        +end_sec
        +note
        +bundle_key
        +role
        +submitted_by
        +preview_path
    }
    class Assignment {
        +status: StatusEnum
        +offer_round
        +expires_at
        +last_notified_at
        +download_token
        +note
        +usage_reference
        +usage_video_url
        +via_preferred_channel
    }
    class Batch {
        +type: BatchTypeEnum
        +started_at
        +finished_at
        +stats
    }
    class Channel {
        +name
        +email
        +youtube_name
        +weight
        +weekly_quota
        +is_video_reception_paused
        +reception_pause_starts_at
        +reception_pause_ends_at
        +approved_at
        +show_on_homepage
    }
    class Download {
        +ip
        +user_agent
        +downloaded_at
    }
    class ChannelVideoBlock {
        +until
    }
    class OfferLinkClick
    class OfferReturn {
        +offer_round
        +reason
    }
    class OfferTeamNote {
        +body
        +rating
    }
    class OfferWatchlistEntry
    class VideoResubmission {
        +finished_at
        +offered_at
    }
    class ChannelConfig
    class Team
    class User
    class ChannelApplication {
        +status: ApplicationEnum
    }

    Video "1" --> "*" Clip : clips
    Video "1" --> "*" Assignment : assignments
    Video "*" --> "0..1" Team : team
    Video "1" --> "0..1" VideoResubmission : resubmission
    Clip "*" --> "0..1" User : user
    Clip "*" --> "0..1" Channel : preferredChannel
    Assignment "*" --> "1" Channel : channel
    Assignment "*" --> "1" Batch : batch
    Assignment "1" --> "*" Download : downloads
    Assignment "1" --> "*" OfferReturn : Rückgaben
    Assignment "1" --> "*" OfferTeamNote : teamNotes
    Assignment "1" --> "0..1" OfferWatchlistEntry : watchlistEntry
    OfferTeamNote "*" --> "1" User : user
    Batch "*" --> "*" Channel : channels
    Channel "1" --> "*" ChannelVideoBlock : videoBlocks
    ChannelVideoBlock "*" --> "1" Video : video
    Channel "1" --> "*" ChannelConfig : config
    Channel "*" --> "*" Team : assignedTeams
    Channel "*" --> "*" User : channelUsers
    OfferLinkClick "*" --> "1" Batch
    OfferLinkClick "*" --> "1" Channel
    OfferLinkClick "*" --> "0..1" User
    Team "*" --> "*" User : users
    Team "*" --> "1" User : owner
    User "1" --> "*" ChannelApplication : channelApplications
    ChannelApplication "*" --> "0..1" Channel : channel
```

## Teams und Webhooks

Jeder Benutzer bekommt mit dem Konto ein persönliches Team (`is_personal`). Es bleibt immer bestehen,
erscheint aber nicht im Teammenü neben geteilten Teams, sondern dient als Rückfallebene. Das zuletzt
geöffnete geteilte Team merkt sich `users.current_team_id`; dorthin gehen Uploads aus Formular, WebDAV
und API. Andere Personen kommen nur per E-Mail-Einladung in ein geteiltes Team, nie in das persönliche.

```mermaid
classDiagram
    direction LR

    class Team {
        +name
        +display_name
        +use_shared_name
        +slug
        +is_personal
    }
    class User {
        +current_team_id
    }
    class TeamInvitation {
        +email
        +token_hash
        +expires_at
        +accepted_at
    }
    class Webhook {
        +url
        +secret (verschlüsselt)
        +events: WebhookEventEnum[]
        +is_active
    }
    class WebhookDelivery {
        +event_id
        +event
        +payload
        +status: WebhookDeliveryStatusEnum
        +attempts
        +response_status
        +last_error
        +delivered_at
    }
    class ChannelTeamPivot {
        +quota
    }

    Team "*" --> "1" User : owner
    Team "*" --> "*" User : users
    User "*" --> "0..1" Team : currentTeam
    Team "1" --> "*" TeamInvitation : invitations
    TeamInvitation "*" --> "1" User : inviter
    Team "1" --> "*" Webhook : webhooks
    Webhook "1" --> "*" WebhookDelivery : deliveries
    Team "1" --> "*" ChannelTeamPivot : channelAssignments
    ChannelTeamPivot "*" --> "1" Channel
```

## Ähnliche Videos

```mermaid
classDiagram
    direction LR

    class VideoFingerprint {
        +frames: list~string~
        +duration_ms
    }
    class VideoSimilarityMatch {
        +score
        +status: VideoSimilarityStatusEnum
        +reviewed_at
    }

    Video "1" --> "0..1" VideoFingerprint
    VideoSimilarityMatch "*" --> "1" Video : video
    VideoSimilarityMatch "*" --> "1" Video : similarVideo
    VideoSimilarityMatch "*" --> "0..1" User : reviewer
```

Ein Treffer ist nur ein Hinweis für die Prüfung im Verwaltungsbereich. Er löscht oder sperrt kein
Video.

## Benutzer, Rechte und Kommunikation

```mermaid
classDiagram
    direction LR

    class User {
        +name
        +email
        +last_login_at
    }
    class Team
    class Role {
        <<RoleEnum>>
        super_admin
        panel_user
        channel_operator
    }
    class Permission
    class Passkey
    class UserMailConfig
    class ActionToken {
        +purpose: TokenPurposeEnum
        +token_hash
        +expires_at
        +used_at
    }
    class MailLog {
        +direction: MailDirection
        +status: MailStatus
    }
    class Activity
    class Config {
        +key
        +value
        +cast_type: ConfigTypeEnum
    }
    class ConfigCategory

    User "*" --> "*" Team : teams
    User "*" --> "*" Role : teamRoles
    Role "*" --> "*" Permission
    Role "*" --> "*" Team : teams
    User "1" --> "*" Passkey
    User "1" --> "*" UserMailConfig : mailConfigs
    ActionToken --> "1" ChannelApplication : subject (morph)
    Config "*" --> "1" ConfigCategory : category
    Activity ..> User : causer
```

## Betrieb

```mermaid
classDiagram
    direction LR
    class WeeklyReport {
        +week
        +status: WeeklyRunStatusEnum
        +report
    }
    class ScheduledTaskRun {
        +task
        +last_succeeded_at
        +last_failed_at
        +last_exit_code
    }
    class Page {
        +slug
        +title
        +section
        +content
    }
```

`WeeklyReport` verhindert, dass ein wiederholter Wochenlauf den Bericht ein zweites Mal verschickt.
`ScheduledTaskRun` speist die Systemübersicht im Verwaltungsbereich, `Page` die redaktionellen Seiten
der öffentlichen Website.

## Blog

```mermaid
classDiagram
    direction LR
    class Post
    class PostTranslation {
        +locale
        +title
        +slug
        +status: PostStatusEnum
        +published_at
    }
    class PostCategory
    class PostCategoryTranslation
    class PostTag
    class PostTagTranslation

    Post "1" --> "*" PostTranslation : translations
    Post "*" --> "1" User : author
    Post "*" --> "0..1" PostCategory : category
    Post "*" --> "*" PostTag : tags
    PostCategory "1" --> "*" PostCategoryTranslation
    PostTag "1" --> "*" PostTagTranslation
```

Die Attributlisten zeigen die fachlich wichtigen Felder, nicht jede Spalte.
