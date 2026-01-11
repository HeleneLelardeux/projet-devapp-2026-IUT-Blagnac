// Gestion des sections de paiement
const paiementRadios = document.querySelectorAll('input[name="paiement"]');
const carteSection = document.getElementById('carte-section');
const paypalSection = document.getElementById('paypal-section');
const form = document.getElementById('checkout-form');
const formCarte = document.getElementById('form-carte');

const btnConfirm = document.querySelector('button[name="confirmer_commande"]');
if (btnConfirm) {
	btnConfirm.addEventListener('click', function(e) {
		if (form) {
			form.submit();
		}
	});
}

// Afficher/masquer les sections selon le moyen de paiement choisi
paiementRadios.forEach(radio => {
	radio.addEventListener('change', function() {
		if (this.value === 'cb') {
			carteSection.style.display = 'block';
			paypalSection.style.display = 'none';
			// Ajouter required aux champs de la carte
			if (formCarte) {
				formCarte.querySelectorAll('input[data-required="true"]').forEach(input => {
					input.setAttribute('required', 'required');
				});
			}
		} else if (this.value === 'paypal') {
			carteSection.style.display = 'none';
			paypalSection.style.display = 'block';
			// Enlever required des champs de la carte
			if (formCarte) {
				formCarte.querySelectorAll('input[required]').forEach(input => {
					input.removeAttribute('required');
				});
			}
		} else {
			carteSection.style.display = 'none';
			paypalSection.style.display = 'none';
			// Enlever required des champs de la carte
			if (formCarte) {
				formCarte.querySelectorAll('input[required]').forEach(input => {
					input.removeAttribute('required');
				});
			}
		}
	});
});

// Gestion des sections de livraison (afficher le formulaire au clic)
const livraisonRadios = document.querySelectorAll('input[name="livraison"]');
const formDomicile = document.getElementById('form-domicile');
const formPointRelais = document.getElementById('form-pointrelais');


if (formDomicile) {
	formDomicile.querySelectorAll('input[required]').forEach(input => {
		input.dataset.required = 'true';
		input.removeAttribute('required');
	});
}
if (formPointRelais) {
	formPointRelais.querySelectorAll('input[required]').forEach(input => {
		input.dataset.required = 'true';
		input.removeAttribute('required');
	});
}
if (formCarte) {
	formCarte.querySelectorAll('input[required]').forEach(input => {
		input.dataset.required = 'true';
		input.removeAttribute('required');
	});
}

if (formDomicile && formDomicile.style.display !== 'none' && formDomicile.style.display !== '') {
	formDomicile.querySelectorAll('input[data-required="true"]').forEach(input => {
		input.setAttribute('required', 'required');
	});
} else if (formPointRelais && formPointRelais.style.display !== 'none' && formPointRelais.style.display !== '') {
	formPointRelais.querySelectorAll('input[data-required="true"]').forEach(input => {
		input.setAttribute('required', 'required');
	});
}

// Mettre required sur la carte si le paiement par CB est sélectionné au chargement
const cbRadio = document.querySelector('input[name="paiement"][value="cb"]');
if (cbRadio && cbRadio.checked && formCarte) {
	formCarte.querySelectorAll('input[data-required="true"]').forEach(input => {
		input.setAttribute('required', 'required');
	});
}

livraisonRadios.forEach(radio => {
	radio.addEventListener('change', function() {
		if (this.value === 'domicile' && formDomicile) {
			formDomicile.style.display = 'block';
			formDomicile.querySelectorAll('input[data-required="true"]').forEach(input => {
				input.setAttribute('required', 'required');
			});
			if (formPointRelais) {
				formPointRelais.style.display = 'none';
				formPointRelais.querySelectorAll('input[required]').forEach(input => {
					input.removeAttribute('required');
				});
			}
		} else if (this.value === 'pointrelais' && formPointRelais) {
			formPointRelais.style.display = 'block';
			formPointRelais.querySelectorAll('input[data-required="true"]').forEach(input => {
				input.setAttribute('required', 'required');
			});
			if (formDomicile) {
				formDomicile.style.display = 'none';
				formDomicile.querySelectorAll('input[required]').forEach(input => {
					input.removeAttribute('required');
				});
			}
		}
	});
});

// Gestion des formulaires d'ajout d'adresse
document.querySelectorAll('.btn-ajouter-adresse').forEach(btn => {
	btn.addEventListener('click', async function(e) {
		e.preventDefault();
		
		const type = this.getAttribute('data-type');
		let num, voie, ville, codePostal, complement, pointRelais;
		
		if (type === 'domicile') {
			const domNum = document.getElementById('dom-num');
			const domVoie = document.getElementById('dom-voie');
			const domVille = document.getElementById('dom-ville');
			const domCodePostal = document.getElementById('dom-codepostal');
			const domComplement = document.getElementById('dom-complement');
			
			if (!domNum || !domVoie || !domVille || !domCodePostal) {
				alert('Formulaire domicile non trouvé');
				return;
			}
			
			num = domNum.value.trim();
			voie = domVoie.value.trim();
			ville = domVille.value.trim();
			codePostal = domCodePostal.value.trim();
			complement = domComplement ? domComplement.value.trim() : '';
			pointRelais = '';
		} else if (type === 'relais') {
			const prNum = document.getElementById('pr-num');
			const prVoie = document.getElementById('pr-voie');
			const prVille = document.getElementById('pr-ville');
			const prCodePostal = document.getElementById('pr-codepostal');
			const prPointRelais = document.getElementById('pr-pointrelais');
			
			if (!prNum || !prVoie || !prVille || !prCodePostal || !prPointRelais) {
				alert('Formulaire point relais non trouvé');
				return;
			}
			
			num = prNum.value.trim();
			voie = prVoie.value.trim();
			ville = prVille.value.trim();
			codePostal = prCodePostal.value.trim();
			complement = '';
			pointRelais = prPointRelais.value.trim();
		}
		
		// Validation des champs obligatoires
		if (!num || !voie || !ville || !codePostal || (type === 'relais' && !pointRelais)) {
			alert('Veuillez remplir tous les champs obligatoires');
			return;
		}
		
		try {
			const response = await fetch('GestionPanier.php', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json'
				},
				body: JSON.stringify({
					action: 'ajouter_adresse',
					type: type,
					num: num,
					voie: voie,
					ville: ville,
					codePostal: codePostal,
					complement: complement,
					pointRelais: pointRelais
				})
			});
			
			const data = await response.json();
			
			if (data.success) {
				const livraisonValue = type === 'relais' ? 'pointrelais' : 'domicile';
				location.href = '?livraison=' + livraisonValue;
			} else {
				alert('Erreur: ' + data.message);
			}
		} catch (error) {
			alert('Erreur lors de l\'ajout de l\'adresse: ' + error);
		}
	});
});

// Gestion du formulaire d'ajout de carte
if (formCarte) {
	const btnSubmit = document.getElementById('btn-submit-carte');
	if (btnSubmit) {
		btnSubmit.addEventListener('click', function(e) {
			e.preventDefault();

			// Récupérer les données du formulaire
			const numeroInput = formCarte.querySelector('.input-carte-numero');
			const titulaireInput = formCarte.querySelector('.input-carte-titulaire');
			const dateInput = formCarte.querySelector('.input-carte-date');
			const cvvInput = formCarte.querySelector('.input-carte-cvv');

			// Validation simple
			const numero = numeroInput.value.replace(/\s/g, '');
			if (!/^\d{13,19}$/.test(numero)) {
				alert('Numéro de carte invalide');
				return;
			}

			// Formatage MM/YY
			const dateMatch = dateInput.value.match(/^(\d{2})\/(\d{2})$/);
			if (!dateMatch) {
				alert('Format date invalide (MM/YY)');
				return;
			}

			// Envoi des données via JSON
			const payload = {
				action: 'ajouter_carte',
				cardNumber: numero,
				titulaire: titulaireInput.value,
				dateExp: dateInput.value,
				cvv: cvvInput.value,
				idClient: document.querySelector('input[name="idClient"]').value || 0
			};

			fetch(window.location.href, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json'
				},
				body: JSON.stringify(payload)
			})
			.then(response => response.json())
			.then(data => {
				if (data.success) {
					window.location.reload();
				} else {
					alert('Erreur : ' + (data.message || 'Une erreur est survenue'));
				}
			})
			.catch(error => {
				alert('Erreur lors de l\'ajout de la carte');
			});
		});
	}
}

// Gestion de la redirection PayPal
const paypalRadio = document.querySelector('input[name="paiement"][value="paypal"]');
if (paypalRadio) {
	paypalRadio.addEventListener('change', function() {
		const paypalDeja = document.querySelector('input[name="paypalDeja"]').value === '1';
		if (!paypalDeja) {
			// Redirection immédiate vers verifPaypal.php
			setTimeout(() => {
				window.location.href = 'include/verifPaypal.php';
			}, 500);
		}
	});
}

// Gestion des points de fidélité avec mise à jour au submit du formulaire
const pointsInput = document.getElementById('points-input');
const maxPointsDisponibles = parseInt(pointsInput.max) || 0;
const btnUpdate = document.querySelector('.btn-update');

// Calculer le maximum de points utilisables pour que le total reste >= 100€
// Formule : TotalTTC - (points * 0.5) >= 100
// points * 0.5 <= TotalTTC - 100
// points <= (TotalTTC - 100) / 0.5
function calculateMaxUsablePoints() {
	const subtotalText = document.getElementById('summary-subtotal').textContent;
	const subtotal = parseFloat(subtotalText.replace(/\s/g, '').replace(',', '.'));
	
	if (subtotal <= 100) {
		return 0; // Pas de points si le total est déjà <= 100€
	}
	
	const maxPoints = Math.floor((subtotal - 100) / 0.5);
	return maxPoints;
}

if (form && pointsInput) {
	// Validation au changement de valeur
	pointsInput.addEventListener('change', function() {
		const inputPoints = parseInt(this.value) || 0;
		const maxUsable = calculateMaxUsablePoints();
		const maxDisponibles = maxPointsDisponibles;
		
		// Le vrai maximum est le minimum entre les points disponibles et les points utilisables
		const trueMax = Math.min(maxDisponibles, maxUsable);
		
		if (inputPoints > trueMax) {
			if (maxUsable < maxDisponibles) {
				alert('Vous ne pouvez utiliser que ' + trueMax + ' points maximum pour garder un total à payer ≥ 100€.');
			} else {
				alert('Vous ne pouvez pas utiliser ' + inputPoints + ' points car vous n\'en avez que ' + maxDisponibles + ' disponibles.');
			}
			this.value = trueMax;
		}
	});

	// Handler pour le bouton "Mettre à jour le total"
	if (btnUpdate) {
		btnUpdate.addEventListener('click', function(e) {
			e.preventDefault();
			
			const inputPoints = parseInt(pointsInput.value) || 0;
			const maxUsable = calculateMaxUsablePoints();
			const maxDisponibles = maxPointsDisponibles;
			
			// Le vrai maximum est le minimum entre les points disponibles et les points utilisables
			const trueMax = Math.min(maxDisponibles, maxUsable);
			
			// Valider et corriger si nécessaire
			let pointsUtilises = inputPoints;
			if (inputPoints > trueMax) {
				if (maxUsable < maxDisponibles) {
					alert('Vous ne pouvez utiliser que ' + trueMax + ' points maximum pour cette commande.');
				} else {
					alert('Vous ne pouvez pas utiliser ' + inputPoints + ' points car vous n\'en avez que ' + maxDisponibles + ' disponibles.');
				}
				pointsUtilises = trueMax;
				pointsInput.value = trueMax;
			}
			
			// Calculer la réduction en euros (1 point = 0,5 €)
			const reduction = pointsUtilises * 0.5;

			// Mettre à jour le résumé de réduction
			const summaryPoints = document.getElementById('summary-points');
			if (summaryPoints) {
				summaryPoints.textContent = '- ' + reduction.toFixed(2).replace('.', ',') + ' €';
			}

			// Recalculer le total à payer
			const subtotalText = document.getElementById('summary-subtotal').textContent;
			const tvaText = document.getElementById('summary-tva').textContent;
			
			// Extraire les nombres en supprimant les espaces et en remplaçant les virgules
			const subtotal = parseFloat(subtotalText.replace(/\s/g, '').replace(',', '.'));
			const tva = parseFloat(tvaText.replace(/\s/g, '').replace(',', '.'));
			const total = Math.max(0, subtotal - reduction);

			// Mettre à jour le total avec formatage français (espaces pour milliers)
			const summaryTotal = document.getElementById('summary-total');
			if (summaryTotal) {
				const formatted = total.toLocaleString('fr-FR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
				summaryTotal.textContent = 'Total à payer : ' + formatted + ' €';
			}
		});
	}

	form.addEventListener('submit', function(e) {
		// Vérifier si c'est un formulaire de carte (action = ajouter_carte)
		const formData = new FormData(this);
		if (formData.has('action') && formData.get('action') === 'ajouter_carte') {
			return; 
		}

		// Vérifier si c'est une soumission de commande (confirmer_commande)
		if (formData.has('confirmer_commande')) {
			return;
		}
	});
}
