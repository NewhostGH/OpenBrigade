{{--
    A form view rendered inside the modal of its list or record page (Concerns\FormModals): only
    its content, with its own styles and scripts (the page's stacks are already flushed).
--}}
<div class="ob-form-modal">
    @yield('content')
</div>
@stack('styles')
@stack('scripts')
