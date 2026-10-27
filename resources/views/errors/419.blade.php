@extends('layouts.errors.minimal')

@section('title', trans('errors.419_title'))
@section('code', trans('errors.419_title'))
@section('message', trans('errors.419_message'))
@section('link')
    <a href="{!! route('home') !!}">{{ trans('errors.back_home') }}</a>
@endsection
