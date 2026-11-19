{{--
    A form view shown in place of its list or record page (?modal=) (Concerns\FormModals): only
    its content, with its own styles and scripts (the page's stacks are already flushed).
--}}
<div class="ob-form-modal">
    @yield('content')
</div>
@stack('styles')
@stack('scripts')
