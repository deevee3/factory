@extends('layout')

@section('content')
    <h1>Checkout cancelled</h1>
    <p>Nothing was charged. You can start the Venue Featured plan again from the billing page.</p>
    <p><a class="button" href="{{ route('billing') }}">Back to billing</a></p>
@endsection
