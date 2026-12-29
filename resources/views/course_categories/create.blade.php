@extends('layouts.master')

@section('title', __('បង្កើតប្រភេទវគ្គសិក្សា | LMS'))

@section('content')
    @include('course_categories._page', ['isEdit' => false])
@endsection
