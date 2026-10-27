@extends('layouts.errors.minimal')

@section('title', trans('errors.429_title'))
@section('code', trans('errors.429_title'))
@section('message', trans('errors.429_message'))
@section('link')
    <a href="{!! route('home') !!}">{{ trans('errors.back_home') }}</a>
@endsection
