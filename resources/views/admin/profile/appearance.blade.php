@extends(config('users-access.view_layout'), [
    'title' => trans('users-access::profile.title.my_profile'),
    'titlePage' => trans('users-access::profile.title.my_profile'),
    'titlePageComplement' => trans('appearance.page_title'),
])

@section('content')
    <x-users-access-profile-nav-tabs />

    <form method="POST" action="{{ route('admin.profile.appearance.update') }}">
        @csrf
        @method('PUT')

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">{{ trans('appearance.card_title') }}</h2>
                <span class="card-meta">{{ trans('appearance.card_meta') }}</span>
            </div>
            <div class="card-body">
                <fieldset class="theme-fieldset" @error('admin_theme') aria-describedby="theme-error" @enderror>
                    <legend>{{ trans('appearance.legend') }}</legend>
                    <p class="theme-hint">{{ trans('appearance.hint') }}</p>

                    @error('admin_theme')
                        <div class="alert alert-danger" id="theme-error" role="alert">{{ $message }}</div>
                    @enderror

                    <div class="theme-grid">
                        @foreach ($themes as $theme)
                            <div class="theme-option">
                                <input type="radio" name="admin_theme" id="theme-{{ $theme->value }}" value="{{ $theme->value }}"
                                    aria-describedby="theme-{{ $theme->value }}-desc"
                                    @checked(old('admin_theme', $currentTheme->value) === $theme->value) />
                                <label class="theme-card" for="theme-{{ $theme->value }}">
                                    <span class="theme-preview" data-theme="{{ $theme->value }}" aria-hidden="true">
                                        <span class="theme-preview__rail"></span>
                                        <span class="theme-preview__bar"></span>
                                        <span class="theme-preview__card">
                                            <span class="theme-preview__title"></span>
                                            <span class="theme-preview__line"></span>
                                            <span class="theme-preview__line"></span>
                                            <span class="theme-preview__btn"></span>
                                            <span class="theme-preview__chip"></span>
                                        </span>
                                    </span>
                                    <span class="theme-meta">
                                        <span class="theme-name">{{ $theme->libelle() }}</span>
                                        <span class="theme-desc" id="theme-{{ $theme->value }}-desc">{{ trans('appearance.themes.'.$theme->value.'.description') }}</span>
                                        <span class="theme-font">{{ trans('appearance.font', ['font' => trans('appearance.themes.'.$theme->value.'.font')]) }}</span>
                                    </span>
                                </label>
                                <span class="theme-check" aria-hidden="true"><i class="fa-light fa-check"></i></span>
                            </div>
                        @endforeach
                    </div>
                </fieldset>
            </div>
        </div>

        <div class="form-savebar mt-3">
            <div class="btn-group me-auto" role="group">
                <x-btn-save />
            </div>
        </div>
    </form>
@endsection
