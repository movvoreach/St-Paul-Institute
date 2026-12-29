@extends('layouts.master')

@section('title', __('បង្កើតគ្រូបង្រៀន | LMS'))

@section('content')
    @include('teachers._page', ['isEdit' => false])
@endsection
