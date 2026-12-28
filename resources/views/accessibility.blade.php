@extends('layouts.app')
@section('indexable', '1')

@section('title', __('accessibility.title'))
@section('description', __('accessibility.description'))

@section('content')
    <div class="panel editorial">
        <h1 class="text-2xl font-bold mb-4">{{ __('accessibility.title') }}</h1>
        <p class="mb-6">{{ __('accessibility.intro') }}</p>

        <section class="mb-6">
            <h2 class="text-xl font-semibold mb-2">{{ __('accessibility.status.heading') }}</h2>
            <p>{{ __('accessibility.status.text') }}</p>
        </section>

        <section class="mb-6">
            <h2 class="text-xl font-semibold mb-2">{{ __('accessibility.limits.heading') }}</h2>
            <ul>
                @foreach (__('accessibility.limits.items') as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        </section>

        <section>
            <h2 class="text-xl font-semibold mb-2">{{ __('accessibility.contact.heading') }}</h2>
            <p>{!! __('accessibility.contact.text', ['imprint' => '<a class="underline" href="' . e(route('impressum')) . '">' . e(__('public.imprint')) . '</a>']) !!}</p>
        </section>
    </div>
@endsection
