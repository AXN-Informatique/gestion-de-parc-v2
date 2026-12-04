<fieldset class="mb-3">
    <legend>Coordonnées</legend>
    <div class="row">
        <div class="col-md-8">
            <div class="mb-3">
                <label for="api-ban-search-helper" class="form-label font-italic">Aide à la saisie de l’adresse</label>
                <sup>
                    <x-help-info content="Recherchez une adresse dans la base d’adresses nationale (BAN)
                        <em>officiellement reconnue par l’administration publique</em> afin de renseigner automatiquement
                        les champs notés BAN avec <strong>des valeurs sûres</strong>."/>
                </sup>
                {{-- Exclu de l’initialisation globale : recherche distante Tom Select (BAN, address/autocompletion.js). --}}
                <select id="api-ban-search-helper" data-tom-select="off"
                    name="api-ban-search-helper"
                    class="form-control form-control-sm">
                </select>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="adresse" class="form-label">Adresse</label>
                        <div class="input-group">
                            <input name="adresse" type="text" id="adresse" class="form-control" value="{{ old('adresse', settings('adresse')) }}">
                            <div class="input-group-text">
                                @include('admin.parameters.app-settings.partials.ban-info')
                            </div>
                        </div>
                    </div>
                </div><!-- .col-* -->
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="adresse_complement" class="form-label">Complément</label>
                        <input name="adresse_complement" type="text" id="adresse_complement" class="form-control" value="{{ old('adresse_complement', settings('adresse_complement')) }}">
                    </div>
                </div><!-- .col-* -->
            </div><!-- .row -->
            <div class="row">
                <div class="col-md-2">
                    <div class="mb-3">
                        <label for="code_postal" class="form-label">Code postal</label>
                        <div class="input-group">
                            <input name="code_postal" type="text" id="code_postal" class="form-control" value="{{ old('code_postal', settings('code_postal')) }}">
                            <div class="input-group-text">
                                @include('admin.parameters.app-settings.partials.ban-info')
                            </div>
                        </div>
                    </div>
                </div><!-- .col-* -->
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="ville" class="form-label">Ville</label>
                        <div class="input-group">
                            <input name="ville" type="text" id="ville" class="form-control" value="{{ old('ville', settings('ville')) }}">
                            <div class="input-group-text">
                                @include('admin.parameters.app-settings.partials.ban-info')
                            </div>
                        </div>
                    </div>
                </div><!-- .col-* -->
                <div class="col-sm-2">
                    <div class="mb-3">
                        <label for="latitude" class="form-label">Latitude</label>
                        <sup>
                            <x-help-info content="Vous pouvez définir ou ajuster la position du marqueur en double-cliquant à un endroit sur la carte.
                                Cela renseignera la <span class='font-italic'>latitude</span> et la <span class='font-italic'>longitude</span>,
                                mais ne modifiera <em>pas</em> l’adresse."/>
                        </sup>
                        <div class="input-group">
                            <input name="latitude" type="text" id="latitude" class="form-control" value="{{ old('latitude', settings('latitude')) }}">
                            <div class="input-group-text">
                                @include('admin.parameters.app-settings.partials.ban-info')
                            </div>
                        </div>
                    </div>
                </div><!-- .col -->
                <div class="col-sm-2">
                    <div class="mb-3">
                        <label for="longitude" class="form-label">Longitude</label>
                        <sup>
                            <x-help-info content="Vous pouvez définir ou ajuster la position du marqueur en double-cliquant à un endroit sur la carte.
                                Cela renseignera la <span class='font-italic'>latitude</span> et la <span class='font-italic'>longitude</span>,
                                mais ne modifiera <em>pas</em> l’adresse."/>
                        </sup>
                        <div class="input-group">
                            <input name="longitude" type="text" id="longitude" class="form-control" value="{{ old('longitude', settings('longitude')) }}">
                            <div class="input-group-text">
                                @include('admin.parameters.app-settings.partials.ban-info')
                            </div>
                        </div>
                    </div>
                </div><!-- .col -->
                <div class="col-sm-2">
                    <div class="mb-3">
                        <label for="zoom_carte" class="form-label">Zoom carte</label>
                        <sup>
                            <x-help-info content="Utilisez les boutons <i class='fa-light fa-square-plus'></i>
                                et <i class='fa-light fa-square-minus'></i> sur la carte
                                pour définir le <span  class='font-italic'>zoom</span>"/>
                        </sup>
                        <input name="zoom_carte" type="text" id="zoom_carte" class="form-control" value="{{ old('zoom_carte', settings('zoom_carte')) }}">
                    </div>
                </div><!-- .col -->
            </div><!-- .row -->
        </div><!-- .col-* -->
        <div class="col-md-4">
            <div id="map" class="w-100 h-100 border rounded mb-3"></div>
        </div><!-- .col-* -->
    </div><!-- .row -->
</fieldset>

@push('styles')
    {{--
        Nous utilisons les styles du CDN car il y a un bug sur les marker compilés avec mix
        <link href="{{ mix('assets/css/leaflet.css') }}" rel="stylesheet">
    --}}
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css"
          integrity="sha512-xodZBNTC5n17Xt2atTPuE1HxjVMSvLVW9ocqUKLsCC5CXdbqCmblAshOMAS6/keqq/sMZMZ19scR4PsZChSR7A=="
          crossorigin=""/>
@endpush

@push('scripts')
    {{--
        Nous utilisons le script du CDN car il y a un bug sur les marker compilés avec mix
        <script src="{{ mix('assets/js/leaflet.js') }}"></script>
    --}}
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"
            integrity="sha512-XQoYMqMTK8LvdxXYG3nZ448hOEQiglfqkJs1NOQV44cWnUrBc8PkAOcXy20w0vlaXaVUearIOBhiXZ5V3ynxwA=="
            crossorigin=""></script>

    <script>
        function loadMap() {
            var lat = document.getElementById('latitude').value;
            var lng = document.getElementById('longitude').value;
            var zoom = document.getElementById('zoom_carte').value;

            // Init map
            var map = L.map('map', {
                scrollWheelZoom: false,
            })
                .setView([
                        lat ? lat : 46.7137,
                        lng ? lng : 2.4655],
                    5
                );

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: 'Map data &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors, ',
            }).addTo(map);

            // Init group
            var markerGroup = L.layerGroup().addTo(map);

            // Action double click
            map.addEventListener('dblclick', function (e) {
                markerGroup.clearLayers();

                createMarker([e.latlng.lat, e.latlng.lng]);

                setInputLatitude(e.latlng.lat);
                setInputLongitude(e.latlng.lng);
                setInputZoom(mymap.getZoom());
            });

            // Action chargement
            if (lat && lng && zoom) {
                createMarker([lat, lng]);
                map.setZoom(zoom)
            }

            // Action zoom
            map.addEventListener('zoom', function () {
                setInputZoom(map.getZoom());
            });

            function createMarker(coords) {
                L.marker(coords, {
                    draggable: false
                })
                    .addTo(markerGroup);
            }

            function setInputLatitude(value) {
                document.getElementById('latitude').value = value;
            }

            function setInputLongitude(value) {
                document.getElementById('longitude').value = value;
            }

            function setInputZoom(value) {
                document.getElementById('zoom_carte').value = value;
            }
        }
    </script>
@endpush

@push('onload')
    window.addressAutoCompletion.address('api-ban-search-helper', [
        {id: '#adresse', apiKey: 'name'},
        {id: '#code_postal', apiKey: 'postcode'},
        {id: '#ville', apiKey: 'city'},
        {id: '#latitude', apiKey: 'lat'},
        {id: '#longitude', apiKey: 'lng'},
    ]);
@endpush
