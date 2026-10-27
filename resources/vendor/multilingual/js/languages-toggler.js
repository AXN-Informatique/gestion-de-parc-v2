
export default function languagesToggler(languages, languageCode, $, useFlagIcon = false)
{
    $(function() {
        $('[data-toggle="languages"]').each(function(){
            let target = $(this);
            let formGroups = $('[lang]', target);

            formGroups.each(function() {
                let formGroup = $(this);

                addButtons(formGroup, languages, target, formGroups, useFlagIcon);

                keydownEvent(formGroup, target, formGroups);
            });

            switchLanguage(languageCode, target, formGroups);
        });
    });

    function addButtons(formGroup, languages, target, formGroups, useFlagIcon)
    {
        languages.forEach(function(language) {
            var button = '<button type="button" class="btn btn-light btn-sm languages-toggler-button" data-lang-code="' + language.code + '">';

            if (useFlagIcon) {
                button += '<span class="fi fi-' + language.icon + '"></span>';
            } else {
                button += language.code;
            }

            button += '</button>'

            $(button)
                .click(function(e) {
                    e.preventDefault();
                    switchLanguage(language.code, target, formGroups, true);
                })
                .appendTo(
                    formGroup.find('.languages-toggler-buttons')
                )
                .tooltip({
                    title: language.name,
                    container: 'body',
                    trigger: 'hover'
                });
        });
    }

    function switchLanguage(languageCode, target, formGroups, focus = false)
    {
        formGroups.each(function() {
            let formGroup = $(this);

            if (languageCode == formGroup.attr('lang')) {
                formGroup.show();

                if (focus) {
                    formGroup.children('.form-control').focus();
                }
            } else {
                formGroup.hide();
            }
        });

        $('.languages-toggler-button', target).each(function() {
            let button = $(this);

            if (languageCode == button.attr('data-lang-code')) {
                button.addClass('active');
            } else {
                button.removeClass('active');
            }
        });
    }

    function keydownEvent(formGroup, target, formGroups)
    {
        formGroup.on('keydown', function(e) {
            if (e.key != 'Tab') {
                return true;
            }

            if (e.shiftKey) {
                let prevLanguageCode = formGroup.prev().attr('lang');

                if (prevLanguageCode == undefined) {
                    return true;
                }

                e.preventDefault();
                switchLanguage(prevLanguageCode, target, formGroups, true);
            } else {
                let nextLanguageCode = formGroup.next().attr('lang');

                if (nextLanguageCode == undefined) {
                    return true;
                }

                e.preventDefault();
                switchLanguage(nextLanguageCode, target, formGroups, true);
            }

            return;
        });
    }
}
