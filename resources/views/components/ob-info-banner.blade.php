{{--
    ob-info-banner: The administrator's login banner (LoginBannerService::visible()).

    Props
    ─────
    banner  array|null  ['text' => …, 'level' => info|warning]; renders nothing when null.

    Example
    ───────
    <x-ob-info-banner :banner="$loginBanner" class="mb-3" />
--}}
@props(['banner' => null])
@if (! empty($banner))
    @php($warning = $banner['level'] === 'warning')
    <div {{ $attributes->merge(['class' => 'alert '.($warning ? 'alert-warning' : 'alert-info').' d-flex gap-2']) }} role="status">
        <i class="fas {{ $warning ? 'fa-exclamation-triangle' : 'fa-info-circle' }} mt-1"></i>
        <div>{!! nl2br(e($banner['text'])) !!}</div>
    </div>
@endif
