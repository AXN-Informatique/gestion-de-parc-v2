<fieldset class="mb-3">
    <legend>Fiches d’intervention</legend>
    <div class="row">
        <div class="col-md-8">
            <div class="mb-3">
                <label for="message_mail_envoi_fiche_intervention" class="form-label">
                    Message du mail d’envoi de la fiche d’intervention
                </label>
                <sup>
                    <x-help-info content="Corps du message utilisé lors de l’envoi d’une fiche d’intervention par e-mail.
                        Ce réglage remplace le paramètre <code>message_mail_envoi_fiche_intervention</code>
                        de l’application de gestion de parc d’origine." />
                </sup>
                <textarea name="message_mail_envoi_fiche_intervention" id="message_mail_envoi_fiche_intervention"
                    rows="6" class="form-control">{{ old('message_mail_envoi_fiche_intervention', settings('message_mail_envoi_fiche_intervention')) }}</textarea>
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->
</fieldset>
