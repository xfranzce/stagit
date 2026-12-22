{{-- About Us, as on stagit.ie/about-us. Text: Admin > Pages > About (copied from the source by `php artisan source:import`). --}}
@extends('layouts.inner')

@section('main')
    <h1 class="stg-title">About Us</h1>
    <div class="stg-copy">{!! $content !!}</div>
@endsection
