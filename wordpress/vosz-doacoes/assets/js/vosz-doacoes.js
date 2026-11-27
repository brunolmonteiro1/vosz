/* Vosz Doações — escolha do valor e formulário integrado do Stripe (ui_mode: form). */
(function () {
	'use strict';

	var config = window.VoszDoacoes || {};

	var APARENCIA = {
		theme: 'stripe',
		inputs: 'condensed',
		labels: 'auto',
		variables: {
			borderRadius: '10px',
			colorBackground: '#ffffff',
			colorPrimary: '#4200AC',
			colorText: '#40372E',
			colorTextSecondary: '#6B6056',
			colorDanger: '#B3261E',
			colorSuccess: '#2E7D4F',
			fontFamily: 'Montserrat, system-ui, -apple-system, "Segoe UI", sans-serif',
			fontSizeBase: '16px',
			spacingUnit: '4px'
		}
	};

	function formatar(centavos) {
		var inteiro = centavos % 100 === 0;
		return 'R$ ' + (centavos / 100).toLocaleString('pt-BR', {
			minimumFractionDigits: inteiro ? 0 : 2,
			maximumFractionDigits: inteiro ? 0 : 2
		});
	}

	function novaChave() {
		if (window.crypto && typeof window.crypto.randomUUID === 'function') {
			return window.crypto.randomUUID();
		}
		var bytes = new Uint8Array(16);
		window.crypto.getRandomValues(bytes);
		return Array.prototype.map.call(bytes, function (b) {
			return ('0' + b.toString(16)).slice(-2);
		}).join('');
	}

	function iniciar(raiz) {
		var $ = function (seletor) { return raiz.querySelector(seletor); };
		var etapas = {
			valor: $('[data-etapa="valor"]'),
			pagamento: $('[data-etapa="pagamento"]'),
			obrigado: $('[data-etapa="obrigado"]')
		};
		if (!etapas.valor) {
			return;
		}

		var minimo = parseInt(raiz.getAttribute('data-minimo'), 10);
		var maximo = parseInt(raiz.getAttribute('data-maximo'), 10);
		var botoes = Array.prototype.slice.call(raiz.querySelectorAll('.vosz-doacao__valor'));
		var outro = $('.vosz-doacao__outro input');
		var continuar = $('.vosz-doacao__continuar');
		var rotuloContinuar = $('.vosz-doacao__continuar-valor');
		var caixaErro = $('.vosz-doacao__erro');
		var carregando = $('.vosz-doacao__carregando');
		var alvoFormulario = $('.vosz-doacao__formulario');
		var armadilha = $('.vosz-doacao__armadilha input');

		var valor = null;
		var tentativa = { valor: null, chave: null };
		var formulario = null;
		var ocupado = false;

		botoes.forEach(function (botao) {
			if (botao.getAttribute('aria-checked') === 'true') {
				valor = parseInt(botao.getAttribute('data-valor'), 10);
			}
		});

		function erro(mensagem) {
			caixaErro.textContent = mensagem || '';
			caixaErro.hidden = !mensagem;
		}

		function mostrar(nome) {
			Object.keys(etapas).forEach(function (chave) {
				if (etapas[chave]) {
					etapas[chave].hidden = chave !== nome;
				}
			});
		}

		function atualizarBotao() {
			rotuloContinuar.textContent = valor ? formatar(valor) : '';
			continuar.disabled = !valor;
		}

		function selecionar(botaoEscolhido) {
			botoes.forEach(function (botao) {
				botao.setAttribute('aria-checked', botao === botaoEscolhido ? 'true' : 'false');
				botao.tabIndex = botao === botaoEscolhido ? 0 : -1;
			});
		}

		botoes.forEach(function (botao, indice) {
			botao.tabIndex = botao.getAttribute('aria-checked') === 'true' ? 0 : -1;
			botao.addEventListener('click', function () {
				selecionar(botao);
				outro.value = '';
				valor = parseInt(botao.getAttribute('data-valor'), 10);
				erro('');
				atualizarBotao();
			});
			botao.addEventListener('keydown', function (evento) {
				var passo = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[evento.key];
				if (!passo) {
					return;
				}
				evento.preventDefault();
				var proximo = botoes[(indice + passo + botoes.length) % botoes.length];
				proximo.focus();
				proximo.click();
			});
		});
		if (!botoes.some(function (b) { return b.tabIndex === 0; }) && botoes[0]) {
			botoes[0].tabIndex = 0;
		}

		outro.addEventListener('input', function () {
			var digitos = outro.value.replace(/\D/g, '').replace(/^0+/, '').slice(0, 7);
			outro.value = digitos ? parseInt(digitos, 10).toLocaleString('pt-BR') : '';
			if (digitos) {
				selecionar(null);
				valor = parseInt(digitos, 10) * 100;
			} else {
				valor = null;
			}
			erro('');
			atualizarBotao();
		});

		function validar() {
			if (!valor) {
				return 'Escolha ou digite um valor.';
			}
			if (valor < minimo) {
				return 'O valor mínimo é ' + formatar(minimo) + '.';
			}
			if (valor > maximo) {
				return 'O valor máximo por doação é ' + formatar(maximo) + '.';
			}
			return '';
		}

		function pedirSessao() {
			if (tentativa.valor !== valor) {
				tentativa = { valor: valor, chave: novaChave() };
			}
			return fetch(config.endpoint, {
				method: 'POST',
				credentials: 'omit',
				headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
				body: JSON.stringify({
					campanha: raiz.getAttribute('data-campanha'),
					valor: valor,
					chave: tentativa.chave,
					retorno: raiz.getAttribute('data-retorno'),
					assinatura: raiz.getAttribute('data-assinatura'),
					site: armadilha ? armadilha.value : ''
				})
			}).then(function (resposta) {
				return resposta.json().catch(function () { return {}; }).then(function (dados) {
					if (!resposta.ok || !dados.client_secret) {
						throw new Error(dados.mensagem || 'Não foi possível iniciar o pagamento. Tente de novo.');
					}
					return dados;
				});
			});
		}

		function iniciarCheckout(stripe, clientSecret) {
			var opcoes = { clientSecret: clientSecret, appearance: APARENCIA };
			if (config.fontesCss) {
				try {
					return stripe.initCheckoutFormSdk(Object.assign({}, opcoes, { fonts: [{ cssSrc: config.fontesCss }] }));
				} catch (e) {
					/* Versões que não aceitam "fonts": segue sem a fonte personalizada. */
				}
			}
			return stripe.initCheckoutFormSdk(opcoes);
		}

		function destruirFormulario() {
			if (!formulario) {
				return;
			}
			try {
				if (typeof formulario.destroy === 'function') {
					formulario.destroy();
				} else if (typeof formulario.unmount === 'function') {
					formulario.unmount();
				}
			} catch (e) { /* nada */ }
			formulario = null;
			alvoFormulario.innerHTML = '';
		}

		function concluir(resultado) {
			var sessao = resultado && resultado.session;
			var pendente = sessao && sessao.status && sessao.status.paymentStatus === 'unpaid';
			if (pendente) {
				etapas.obrigado.querySelector('h2').textContent = 'Pagamento em processamento';
				etapas.obrigado.querySelector('p').textContent = 'Assim que o banco confirmar, a doação é registrada. Você recebe a confirmação por e-mail.';
			}
			destruirFormulario();
			mostrar('obrigado');
			etapas.obrigado.focus();
		}

		continuar.addEventListener('click', function () {
			if (ocupado) {
				return;
			}
			var problema = validar();
			if (problema) {
				erro(problema);
				(outro.value ? outro : continuar).focus();
				return;
			}
			if (typeof window.Stripe !== 'function') {
				erro('O pagamento seguro não carregou. Verifique sua conexão e recarregue a página.');
				return;
			}

			ocupado = true;
			erro('');
			$('.vosz-doacao__resumo-valor').textContent = formatar(valor);
			carregando.hidden = false;
			mostrar('pagamento');

			var stripe = window.Stripe(config.chavePublica);

			pedirSessao().then(function (dados) {
				var checkout = iniciarCheckout(stripe, dados.client_secret);
				formulario = checkout.createForm({ layout: 'expanded' });
				formulario.mount(alvoFormulario);
				if (typeof formulario.on === 'function') {
					formulario.on('ready', function () { carregando.hidden = true; });
				}
				return checkout.loadActions().then(function (carregado) {
					if (carregado.type !== 'success') {
						throw new Error('Não foi possível carregar o pagamento. Recarregue a página.');
					}
					carregando.hidden = true;
					formulario.on('confirm', function (evento) {
						erro('');
						carregado.actions.confirm({ formConfirmEvent: evento, redirect: 'if_required' }).then(function (resultado) {
							if (resultado && resultado.type === 'error') {
								erro((resultado.error && resultado.error.message) || 'O pagamento não foi concluído.');
								return;
							}
							concluir(resultado);
						});
					});
				});
			}).catch(function (falha) {
				destruirFormulario();
				mostrar('valor');
				erro(falha && falha.message ? falha.message : 'Não foi possível iniciar o pagamento. Tente de novo.');
			}).then(function () {
				ocupado = false;
				carregando.hidden = true;
			});
		});

		var alterar = $('.vosz-doacao__alterar');
		if (alterar) {
			alterar.addEventListener('click', function () {
				destruirFormulario();
				mostrar('valor');
				continuar.focus();
			});
		}

		atualizarBotao();
	}

	function copiar(botao) {
		var texto = botao.getAttribute('data-copiar');
		var original = botao.textContent;
		var feito = function () {
			botao.textContent = 'Copiada!';
			setTimeout(function () { botao.textContent = original; }, 2000);
		};
		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(texto).then(feito);
			return;
		}
		var campo = document.createElement('textarea');
		campo.value = texto;
		campo.setAttribute('readonly', '');
		campo.style.position = 'absolute';
		campo.style.left = '-9999px';
		document.body.appendChild(campo);
		campo.select();
		try { document.execCommand('copy'); feito(); } catch (e) { /* nada */ }
		document.body.removeChild(campo);
	}

	function preparar() {
		Array.prototype.forEach.call(document.querySelectorAll('.vosz-doacao'), iniciar);
	}

	document.addEventListener('click', function (evento) {
		var botao = evento.target.closest && evento.target.closest('.vosz-doacao__copiar');
		if (botao) {
			copiar(botao);
		}
	});

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', preparar);
	} else {
		preparar();
	}
})();
