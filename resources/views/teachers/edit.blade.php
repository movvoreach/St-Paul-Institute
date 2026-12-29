@extends('layouts.master')

@section('title', __('កែប្រែគ្រូបង្រៀន | LMS'))

@section('content')
    @include('teachers._page', ['isEdit' => true])
@endsection
