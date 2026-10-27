@extends('layouts.errors.minimal')

@section('title', trans('errors.403_title'))
@section('code', trans('errors.403_title'))
@section('message', trans('errors.403_message'))
@section('link')
    <a href="{!! route('home') !!}">{{ trans('errors.back_home') }}</a>
@endsection
