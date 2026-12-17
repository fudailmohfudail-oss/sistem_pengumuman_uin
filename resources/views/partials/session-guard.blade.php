<form
    id="autoIdleTimeoutForm"
    action="{{ route('admin.session.timeout') }}"
    method="POST"
    class="d-none"
    data-login-url="{{ route('admin.login', ['session_notice' => 'logged_out']) }}"
    data-timeout-url="{{ route('user.index', ['session_notice' => 'timeout']) }}"
    data-ping-url="{{ route('admin.session.ping') }}"
>
    @csrf
</form>

<script src="{{ asset('js/session-guard.js') }}?v={{ substr((string) md5_file(public_path('js/session-guard.js')), 0, 8) }}" defer></script>
