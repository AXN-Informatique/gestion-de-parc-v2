@extends('layouts.errors.minimal')

@section('title', trans('errors.404_title'))
@section('code', trans('errors.404_title'))
@section('message', trans('errors.404_message'))
@section('link')
    <a href="{!! route('home') !!}">{{ trans('errors.back_home') }}</a>
@endsection
