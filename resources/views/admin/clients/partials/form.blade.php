@include('admin.clients.partials.form-sections')

<div class="form-savebar mt-3">
    <div class="btn-group me-auto" role="group">
        <x-btn-save />
        <x-btn-back-list :url="route('admin.clients.list', session('clients-qs', []))" />
    </div>
    <div class="small text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
</div>
