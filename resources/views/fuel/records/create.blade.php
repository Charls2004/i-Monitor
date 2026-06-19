@extends('layouts.app')
@section('title', 'Create Fuel Record')

@section('content')
<div class="im-page-header mb-6 flex flex-col md:flex-row md:items-center justify-between">
    <div class="im-page-header__intro mb-4 md:mb-0">
        <h2 class="text-2xl font-bold text-gray-900">Record New Fuel Transaction</h2>
        <p class="text-sm text-gray-500">Enter liters, expense, and upload supporting documents.</p>
    </div>
</div>

@if($errors->any())
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <ul class="list-disc list-inside space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

@include('fuel.records._form')

@endsection
