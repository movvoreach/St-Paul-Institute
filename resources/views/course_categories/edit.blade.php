@extends('layouts.master')

@section('title', __('កែប្រែប្រភេទវគ្គសិក្សា | LMS'))

@section('content')
    @include('course_categories._page', ['isEdit' => true])
@endsection
