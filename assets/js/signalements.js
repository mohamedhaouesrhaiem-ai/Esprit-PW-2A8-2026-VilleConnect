/**
 * Scripts du module Signalements (Front & Back Office) :
 * - Suggestion automatique de catégorie par mots-clés
 * - Prévisualisation & contrôle client de la photo (JPG/PNG, max 2 Mo)
 * - Carte Leaflet (sélecteur de position et visualisation des points colorés par statut)
 */
(function (window) {
    'use strict';

    function normalizeText(str) {
        return String(str || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    /** 13. Suggestion automatique de catégorie basée sur des règles simples par mots-clés. */
    function initCategorySuggester(titleId, descId, selectId, hintId) {
        var titleEl = document.getElementById(titleId);
        var descEl = document.getElementById(descId);
        var selectEl = document.getElementById(selectId);
        var hintEl = document.getElementById(hintId);
        if (!titleEl || !selectEl || !hintEl) return;

        var rules = [
            { cat: 'eclairage', words: ['lampadaire', 'lumiere', 'eclairage', 'ampoule', 'poteau', 'sombre', 'noir'] },
            { cat: 'voirie', words: ['nid-de-poule', 'nid de poule', 'trou', 'route', 'chaussee', 'trottoir', 'bitume', 'asphalte', 'panneau', 'feu'] },
            { cat: 'proprete', words: ['poubelle', 'dechet', 'ordure', 'sale', 'salete', 'benne', 'nettoyage', 'egout', 'encombrant'] },
            { cat: 'espaces verts', words: ['arbre', 'parc', 'jardin', 'pelouse', 'herbe', 'branche', 'fleur', 'espace vert'] }
        ];

        var userTouchedSelect = false;
        selectEl.addEventListener('change', function () {
            userTouchedSelect = selectEl.value !== '';
        });

        function findCategoryOption(targetCat) {
            var opts = selectEl.options;
            for (var i = 0; i < opts.length; i++) {
                var norm = normalizeText(opts[i].getAttribute('data-fr') || opts[i].text);
                if (norm.indexOf(targetCat) !== -1) {
                    return opts[i];
                }
            }
            return null;
        }

        function evaluate() {
            var text = normalizeText(titleEl.value + ' ' + (descEl ? descEl.value : ''));
            var matchedOption = null;

            for (var r = 0; r < rules.length; r++) {
                var rule = rules[r];
                for (var w = 0; w < rule.words.length; w++) {
                    if (text.indexOf(rule.words[w]) !== -1) {
                        matchedOption = findCategoryOption(rule.cat);
                        break;
                    }
                }
                if (matchedOption) break;
            }

            if (!matchedOption) {
                hintEl.style.display = 'none';
                hintEl.innerHTML = '';
                return;
            }

            if (!userTouchedSelect && selectEl.value === '') {
                selectEl.value = matchedOption.value;
                selectEl.dispatchEvent(new Event('change'));
            }

            hintEl.style.display = 'block';
            hintEl.innerHTML = '';
            var icon = document.createElement('i');
            icon.className = 'fa fa-lightbulb text-warning me-1';
            hintEl.appendChild(icon);

            var msg = document.createTextNode(' Catégorie suggérée : ');
            hintEl.appendChild(msg);

            var strong = document.createElement('strong');
            strong.textContent = matchedOption.text;
            hintEl.appendChild(strong);

            if (selectEl.value !== matchedOption.value) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn-sm btn-outline-primary ms-2 py-0 px-2';
                btn.textContent = 'Appliquer';
                btn.addEventListener('click', function () {
                    selectEl.value = matchedOption.value;
                    selectEl.dispatchEvent(new Event('change'));
                    evaluate();
                });
                hintEl.appendChild(btn);
            }
        }

        titleEl.addEventListener('input', evaluate);
        if (descEl) descEl.addEventListener('input', evaluate);
    }

    /** 5. Prévisualisation et vérification taille/type côté client avant envoi. */
    function initPhotoPreview(inputId, wrapId, imgId, errId) {
        var input = document.getElementById(inputId);
        var wrap = document.getElementById(wrapId);
        var img = document.getElementById(imgId);
        var err = document.getElementById(errId);
        if (!input || !wrap || !img) return;

        input.addEventListener('change', function () {
            if (err) { err.textContent = ''; err.style.display = 'none'; }
            wrap.style.display = 'none';
            if (!input.files || !input.files[0]) return;

            var file = input.files[0];
            if (file.type !== 'image/jpeg' && file.type !== 'image/png') {
                if (err) {
                    err.textContent = 'Format invalide : choisissez une image JPG ou PNG.';
                    err.style.display = 'block';
                }
                input.value = '';
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                if (err) {
                    err.textContent = 'Image trop lourde : taille maximale 2 Mo.';
                    err.style.display = 'block';
                }
                input.value = '';
                return;
            }

            var reader = new FileReader();
            reader.onload = function (e) {
                img.src = e.target.result;
                wrap.style.display = 'block';
            };
            reader.readAsDataURL(file);
        });
    }

    /** 10a. Carte Leaflet de sélection d'emplacement (clic pour placer le marqueur). */
    function initLeafletPicker(mapId, latId, lngId, labelId, geoBtnId, clearBtnId) {
        var mapEl = document.getElementById(mapId);
        var latEl = document.getElementById(latId);
        var lngEl = document.getElementById(lngId);
        var labelEl = document.getElementById(labelId);
        if (!mapEl || !latEl || !lngEl || typeof window.L === 'undefined') return;

        var defaultLat = 36.8065;
        var defaultLng = 10.1815;
        var hasInit = latEl.value !== '' && lngEl.value !== '';
        var startLat = hasInit ? parseFloat(latEl.value) : defaultLat;
        var startLng = hasInit ? parseFloat(lngEl.value) : defaultLng;

        var map = window.L.map(mapId).setView([startLat, startLng], hasInit ? 15 : 12);
        window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            referrerPolicy: 'strict-origin-when-cross-origin',
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        var marker = null;

        function setPosition(lat, lng) {
            latEl.value = lat.toFixed(6);
            lngEl.value = lng.toFixed(6);
            if (marker) {
                marker.setLatLng([lat, lng]);
            } else {
                marker = window.L.marker([lat, lng]).addTo(map);
            }
            if (labelEl) {
                labelEl.textContent = 'Position sélectionnée : ' + lat.toFixed(5) + ', ' + lng.toFixed(5);
            }
        }

        if (hasInit) {
            setPosition(startLat, startLng);
        }

        map.on('click', function (e) {
            setPosition(e.latlng.lat, e.latlng.lng);
        });

        var geoBtn = geoBtnId ? document.getElementById(geoBtnId) : null;
        if (geoBtn && navigator.geolocation) {
            geoBtn.addEventListener('click', function () {
                navigator.geolocation.getCurrentPosition(function (pos) {
                    var lat = pos.coords.latitude;
                    var lng = pos.coords.longitude;
                    map.setView([lat, lng], 16);
                    setPosition(lat, lng);
                }, function () {
                    alert("Impossible d'obtenir votre position GPS. Cliquez directement sur la carte.");
                });
            });
        }

        var clearBtn = clearBtnId ? document.getElementById(clearBtnId) : null;
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                latEl.value = '';
                lngEl.value = '';
                if (marker) {
                    map.removeLayer(marker);
                    marker = null;
                }
                if (labelEl) {
                    labelEl.textContent = 'Cliquez sur la carte pour indiquer le lieu exact (optionnel).';
                }
            });
        }
    }

    /** 10b. Carte Leaflet de visualisation avec marqueurs colorés par statut. */
    function initLeafletViewer(mapId, points) {
        var mapEl = document.getElementById(mapId);
        if (!mapEl || typeof window.L === 'undefined') return null;

        var map = window.L.map(mapId).setView([36.8065, 10.1815], 12);
        window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            referrerPolicy: 'strict-origin-when-cross-origin',
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        var colors = {
            1: '#6c7a89', // En attente
            2: '#F39C12', // En cours
            3: '#2ECC71'  // Résolu
        };

        var bounds = [];
        (points || []).forEach(function (p) {
            var lat = parseFloat(p.latitude);
            var lng = parseFloat(p.longitude);
            if (isNaN(lat) || isNaN(lng)) return;

            var color = colors[parseInt(p.statut_id, 10)] || '#0B3C5D';
            var marker = window.L.circleMarker([lat, lng], {
                radius: 9,
                fillColor: color,
                color: '#ffffff',
                weight: 2,
                opacity: 1,
                fillOpacity: 0.92
            }).addTo(map);

            var wrap = document.createElement('div');
            var title = document.createElement('strong');
            title.textContent = p.titre || '';
            wrap.appendChild(title);

            var info = document.createElement('div');
            info.style.fontSize = '12px';
            info.style.marginTop = '4px';
            info.textContent = (p.categorie_nom || '') + ' • ' + (p.statut_nom || '') + ' • Priorité : ' + (p.priorite || 'Normale');
            wrap.appendChild(info);

            if (p.adresse) {
                var addr = document.createElement('div');
                addr.style.fontSize = '12px';
                addr.style.color = '#666';
                addr.textContent = p.adresse;
                wrap.appendChild(addr);
            }

            marker.bindPopup(wrap);
            bounds.push([lat, lng]);
        });

        if (bounds.length > 0) {
            map.fitBounds(bounds, { padding: [30, 30], maxZoom: 15 });
        }
        return map;
    }

    /** Utilitaire commun pour afficher / effacer l'erreur Bootstrap sous un champ. */
    function setFieldFeedback(field, message, showError) {
        if (!field) return;
        var parent = field.parentElement;
        if (!parent) return;
        var fb = parent.querySelector('.sig-js-feedback');
        if (!fb) {
            fb = document.createElement('div');
            fb.className = 'invalid-feedback sig-js-feedback';
            field.insertAdjacentElement('afterend', fb);
        }
        if (message && showError) {
            field.classList.add('is-invalid');
            field.classList.remove('is-valid');
            fb.textContent = message;
            fb.style.display = 'block';
        } else if (!message) {
            field.classList.remove('is-invalid');
            if (field.value.trim() !== '') {
                field.classList.add('is-valid');
            } else {
                field.classList.remove('is-valid');
            }
            fb.textContent = '';
            fb.style.display = 'none';
        } else {
            field.classList.remove('is-invalid', 'is-valid');
            fb.textContent = '';
            fb.style.display = 'none';
        }
    }

    /** 2. Validation JavaScript en direct (frappe) + blocage du bouton Envoyer. */
    function initSignalementFormValidation(formSelector) {
        var form = document.querySelector(formSelector);
        if (!form) return;

        var titre = form.querySelector('#titre');
        var categorie = form.querySelector('#categorie_id');
        var priorite = form.querySelector('#priorite');
        var adresse = form.querySelector('#adresse');
        var description = form.querySelector('#description');
        var submitBtn = form.querySelector('button[type="submit"]');
        var touched = {};
        var submittedOnce = false;

        // Compteur de caractères en direct pour la description
        var descCounter = null;
        if (description && description.parentElement) {
            descCounter = document.createElement('small');
            descCounter.className = 'text-muted d-block mt-1';
            description.parentElement.appendChild(descCounter);
        }

        // Message d'aide sous le bouton si désactivé
        var submitHint = null;
        if (submitBtn && submitBtn.parentElement) {
            submitHint = document.createElement('div');
            submitHint.className = 'text-danger small mt-2 text-center';
            submitHint.style.display = 'none';
            submitBtn.insertAdjacentElement('afterend', submitHint);
        }

        function checkField(name) {
            if (name === 'titre' && titre) {
                var len = titre.value.trim().length;
                if (len < 3 || len > 255) return 'Le titre doit contenir entre 3 et 255 caractères.';
            }
            if (name === 'categorie_id' && categorie) {
                if (!categorie.value || parseInt(categorie.value, 10) <= 0) return 'Veuillez choisir une catégorie.';
            }
            if (name === 'priorite' && priorite) {
                if (['Faible', 'Normale', 'Urgente'].indexOf(priorite.value) === -1) return 'Priorité invalide.';
            }
            if (name === 'adresse' && adresse) {
                if (adresse.value.trim().length > 255) return "L'adresse ne doit pas dépasser 255 caractères.";
            }
            if (name === 'description' && description) {
                var dLen = description.value.trim().length;
                if (descCounter) {
                    descCounter.textContent = dLen + ' / 10 caractères minimum';
                }
                if (dLen < 10) return 'La description doit contenir au moins 10 caractères.';
            }
            return '';
        }

        function validateAll(forceShow) {
            var fields = [
                ['titre', titre],
                ['categorie_id', categorie],
                ['priorite', priorite],
                ['adresse', adresse],
                ['description', description]
            ];
            var hasError = false;
            var anyTouched = false;

            fields.forEach(function (pair) {
                var name = pair[0];
                var el = pair[1];
                if (!el) return;
                var msg = checkField(name);
                if (msg) hasError = true;
                if (touched[name]) anyTouched = true;
                setFieldFeedback(el, msg, forceShow || submittedOnce || !!touched[name]);
            });

            if (submitBtn) {
                var shouldDisable = hasError && (forceShow || submittedOnce || anyTouched);
                submitBtn.disabled = shouldDisable;
                if (submitHint) {
                    if (shouldDisable) {
                        submitHint.textContent = 'Corrigez les champs en rouge pour activer l\'envoi.';
                        submitHint.style.display = 'block';
                    } else {
                        submitHint.style.display = 'none';
                    }
                }
            }
            return !hasError;
        }

        [
            ['titre', titre, 'input'],
            ['categorie_id', categorie, 'change'],
            ['priorite', priorite, 'change'],
            ['adresse', adresse, 'input'],
            ['description', description, 'input']
        ].forEach(function (item) {
            var name = item[0], el = item[1], evt = item[2];
            if (!el) return;
            el.addEventListener(evt, function () {
                touched[name] = true;
                validateAll(false);
            });
            el.addEventListener('blur', function () {
                touched[name] = true;
                validateAll(false);
            });
        });

        form.addEventListener('submit', function (e) {
            submittedOnce = true;
            if (!validateAll(true)) {
                e.preventDefault();
                var firstInvalid = form.querySelector('.is-invalid');
                if (firstInvalid) firstInvalid.focus();
            }
        });

        // Initialiser le compteur sans afficher d'erreurs prématurées
        checkField('description');
    }

    /** Validation JavaScript pour le formulaire Catégorie (Back Office). */
    function initCategoryFormValidation(formSelector) {
        var form = document.querySelector(formSelector);
        if (!form) return;
        var nom = form.querySelector('#nom');
        var submitBtn = form.querySelector('button[type="submit"]');
        if (!nom) return;
        var touched = false;

        function check(show) {
            var len = nom.value.trim().length;
            var msg = (len < 2 || len > 100) ? 'Le nom doit contenir entre 2 et 100 caractères.' : '';
            setFieldFeedback(nom, msg, show);
            if (submitBtn && show) {
                submitBtn.disabled = !!msg;
            } else if (submitBtn && !msg) {
                submitBtn.disabled = false;
            }
            return !msg;
        }

        nom.addEventListener('input', function () { touched = true; check(true); });
        nom.addEventListener('blur', function () { touched = true; check(true); });
        form.addEventListener('submit', function (e) {
            if (!check(true)) {
                e.preventDefault();
                nom.focus();
            }
        });
        if (touched) check(true);
    }

    /** Sélecteur visuel par pilules synchronisé avec le <select id="priorite">. */
    function initPriorityPills(selectId, containerId) {
        var selectEl = document.getElementById(selectId);
        var container = document.getElementById(containerId);
        if (!selectEl || !container) return;

        var buttons = container.querySelectorAll('.sig-prio-pill-btn');
        function syncActive() {
            buttons.forEach(function (btn) {
                if (btn.getAttribute('data-val') === selectEl.value) {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            });
        }
        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                selectEl.value = btn.getAttribute('data-val');
                selectEl.dispatchEvent(new Event('change'));
                syncActive();
            });
        });
        selectEl.addEventListener('change', syncActive);
        syncActive();
    }

    window.SigModule = {
        initCategorySuggester: initCategorySuggester,
        initPhotoPreview: initPhotoPreview,
        initLeafletPicker: initLeafletPicker,
        initLeafletViewer: initLeafletViewer,
        initSignalementFormValidation: initSignalementFormValidation,
        initCategoryFormValidation: initCategoryFormValidation,
        initPriorityPills: initPriorityPills
    };
})(window);
