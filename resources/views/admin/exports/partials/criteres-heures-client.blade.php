<div class="ex-criteres">
    <div class="mb-3">
        <label class="form-label" for="ex-hc-client">Client <span class="text-danger" aria-hidden="true">*</span><span class="visually-hidden">(obligatoire)</span></label>
        <select class="form-select" id="ex-hc-client" data-tom-select="off" required aria-describedby="ex-aide-client">
            <option value="">Choisir un client…</option>
            @foreach ($clients as $client)
                <option value="{{ $client->id }}" @selected($clientPreselectionneId === $client->id)>{{ $client->raison_sociale }}</option>
            @endforeach
        </select>
        <div class="form-text" id="ex-aide-client">Les contrats proposés dépendent du client choisi.</div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="ex-hc-contrat">Contrat de maintenance</label>
        <select class="form-select" id="ex-hc-contrat" data-tom-select="off" aria-describedby="ex-aide-contrat" disabled>
            <option value="">Tous</option>
        </select>
        <div class="form-text" id="ex-aide-contrat">Choisissez d’abord un client.</div>
    </div>
    <div class="ex-periodes">
        <fieldset>
            <legend>Période de la demande <span class="text-body-secondary fw-normal">(facultatif)</span></legend>
            <div class="ex-range">
                <div><label for="ex-hc-dem-du">Du</label><input type="date" class="form-control" id="ex-hc-dem-du"></div>
                <div><label for="ex-hc-dem-au">Au</label><input type="date" class="form-control" id="ex-hc-dem-au"></div>
            </div>
        </fieldset>
        <fieldset>
            <legend>Période de l’intervention <span class="text-body-secondary fw-normal">(facultatif)</span></legend>
            <div class="ex-range">
                <div><label for="ex-hc-int-du">Du</label><input type="date" class="form-control" id="ex-hc-int-du"></div>
                <div><label for="ex-hc-int-au">Au</label><input type="date" class="form-control" id="ex-hc-int-au"></div>
            </div>
        </fieldset>
    </div>
    <p class="ex-hint">
        <i class="fa-light fa-circle-info" aria-hidden="true"></i>
        <span>Sans période, l’export reprend tous les comptes-rendus du client.</span>
    </p>
</div>
