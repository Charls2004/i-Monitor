@if (session('job_order_download_url'))
    <iframe hidden src="{{ session('job_order_download_url') }}" title="Job order download"></iframe>
@endif
