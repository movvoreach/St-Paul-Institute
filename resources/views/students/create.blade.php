@extends('layouts.master')

@section('title', __('បន្ថែមនិស្សិត | LMS'))

@section('content')
    @include('students._page', ['isEdit' => false])
@endsection
