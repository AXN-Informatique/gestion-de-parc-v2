@extends(config('users-access.view_layout'), [
    'title' => trans('users-access::profile.title.my_profile'),
    'titlePage' => trans('users-access::profile.title.my_profile'),
    'titlePageComplement' => trans('user-notifications::user-notifications.preferences.page_title'),
])

@section('content')
    <x-users-access-profile-nav-tabs />

    <x-user-notifications-preferences-form />
@endsection
