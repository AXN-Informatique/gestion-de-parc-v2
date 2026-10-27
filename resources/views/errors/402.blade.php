@extends('layouts.errors.minimal')

@section('title', trans('errors.402_title'))
@section('code', trans('errors.402_title'))
@section('message', trans('errors.402_message'))
@section('link')
    <a href="{!! route('home') !!}">{{ trans('errors.back_home') }}</a>
@endsection
