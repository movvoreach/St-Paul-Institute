@extends('layouts.master')

@section('title', 'បន្ថែមនិស្សិត | LMS')

@section('content')
    @include('students._page', ['isEdit' => false])
@endsection
