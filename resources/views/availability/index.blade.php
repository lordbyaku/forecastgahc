@extends('layouts.app', ['title' => 'Meeting Room'])

@section('content')
<h1 class="mb-5 text-2xl font-extrabold">Ketersediaan Meeting Room</h1>
@include('partials.availability-grid', ['action' => route('availability.index')])
@endsection
