{{-- Merged into /driver/defects --}}
<script>window.location.replace("{{ route('driver.defects.index', request()->query()) }}");</script>
@include('driver.defects.index')
