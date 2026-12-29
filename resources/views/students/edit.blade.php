@extends('layouts.master')

@section('title', __('កែប្រែនិស្សិត | LMS'))

@section('content')
    @include('students._page', ['isEdit' => true])
@endsection
