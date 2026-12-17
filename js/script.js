document.addEventListener('DOMContentLoaded', function () {
    iniciarFormularioContacto();
    iniciarFiltroTabela();
    iniciarMarcacoes();
    iniciarRegisto();
    iniciarLogin();
    iniciarPerfil();
    iniciarConfirmacoes();
    iniciarCaixasPagamento();
    iniciarVoltarAoTopo();
});

function mostrarErroCampo(campo, texto) {
    var grupo = campo.closest('.grupo-form');
    var aviso = grupo.querySelector('.msg-erro');
    if (!aviso) {
        aviso = document.createElement('span');
        aviso.className = 'msg-erro';
        aviso.setAttribute('role', 'alert');
        grupo.appendChild(aviso);
    }
    aviso.textContent = texto;
    campo.classList.toggle('campo-invalido', texto !== '');
    campo.setAttribute('aria-invalid', texto !== '' ? 'true' : 'false');
}

function ligarValidacao(regras) {
    function validar(id) {
        var campo = document.getElementById(id);
        var valor = campo.type === 'checkbox' ? campo.checked : campo.value;
        var erro = regras[id](valor, campo);
        mostrarErroCampo(campo, erro);
        return erro === '';
    }

    Object.keys(regras).forEach(function (id) {
        var campo = document.getElementById(id);
        var imediato = campo.type === 'checkbox' || campo.type === 'date' ||
            campo.type === 'file' || campo.tagName === 'SELECT';
        campo.addEventListener(imediato ? 'change' : 'blur', function () { validar(id); });
        campo.addEventListener('input', function () {
            if (campo.classList.contains('campo-invalido')) validar(id);
        });
    });

    return {
        validar: validar,
        validarTodos: function () {
            var primeiro = null;
            Object.keys(regras).forEach(function (id) {
                if (!validar(id) && !primeiro) primeiro = document.getElementById(id);
            });
            return primeiro;
        }
    };
}

function nomeValido(v) {
    return v.trim().length >= 3 && /^[A-Za-zÀ-ÿ' -]+$/.test(v.trim());
}

function emailValido(v) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim());
}

function telefoneValido(v) {
    return /^\d{9,13}$/.test(v.replace(/[\s+()-]/g, ''));
}

function passwordValida(v) {
    return v.length >= 8 && /[A-Za-z]/.test(v) && /\d/.test(v);
}

function contadorCaracteres(campo, max) {
    var contador = document.createElement('small');
    contador.className = 'contador';
    campo.closest('.grupo-form').appendChild(contador);
    campo.setAttribute('maxlength', String(max));

    function atualizar() {
        contador.textContent = campo.value.length + ' / ' + max + ' caracteres';
    }
    campo.addEventListener('input', atualizar);
    atualizar();
}

function ligarMostrarPassword(campo) {
    var envolucro = document.createElement('div');
    envolucro.className = 'campo-pass';
    campo.parentNode.insertBefore(envolucro, campo);
    envolucro.appendChild(campo);

    var botao = document.createElement('button');
    botao.type = 'button';
    botao.className = 'btn-ver-pass';
    botao.textContent = 'Mostrar';
    botao.setAttribute('aria-label', 'Mostrar ou esconder a palavra-passe');
    botao.addEventListener('click', function () {
        var visivel = campo.type === 'text';
        campo.type = visivel ? 'password' : 'text';
        botao.textContent = visivel ? 'Mostrar' : 'Esconder';
    });
    envolucro.appendChild(botao);
}

function protegerEnvio(form) {
    var botao = form.querySelector('.btn-submeter');
    if (!botao) return;
    var textoOriginal = botao.textContent;
    form.addEventListener('submit', function (e) {
        if (e.defaultPrevented) return;
        botao.disabled = true;
        botao.textContent = 'A enviar...';
    });
    window.addEventListener('pageshow', function () {
        botao.disabled = false;
        botao.textContent = textoOriginal;
    });
}

function iniciarFormularioContacto() {
    var form = document.getElementById('form-contacto');
    if (!form) return;

    var validacao = ligarValidacao({
        nome: function (v) {
            if (v.trim().length < 3) return 'Indique o seu nome completo (mínimo 3 caracteres).';
            if (!/^[A-Za-zÀ-ÿ' -]+$/.test(v.trim())) return 'O nome só pode conter letras.';
            return '';
        },
        email: function (v) {
            return emailValido(v) ? '' : 'Indique um email válido (ex.: nome@email.com).';
        },
        telefone: function (v) {
            if (v.trim() === '') return '';
            return telefoneValido(v) ? '' : 'Indique um número de telefone válido (9 a 13 dígitos).';
        },
        assunto: function (v) {
            return v === '' ? 'Selecione o serviço ou assunto.' : '';
        },
        mensagem: function (v) {
            return v.trim().length < 10 ? 'A mensagem deve ter pelo menos 10 caracteres.' : '';
        }
    });

    contadorCaracteres(document.getElementById('mensagem'), 500);

    form.addEventListener('submit', function (e) {
        var primeiroErro = validacao.validarTodos();
        if (primeiroErro) {
            e.preventDefault();
            primeiroErro.focus();
        }
    });
    protegerEnvio(form);
}

function iniciarFiltroTabela() {
    var campo = document.getElementById('filtro-servico');
    var ordenar = document.getElementById('ordenar-servico');
    var tabela = document.querySelector('.tabela-precos');
    if (!tabela || (!campo && !ordenar)) return;

    var corpo = tabela.querySelector('tbody');
    var linhas = Array.prototype.slice.call(corpo.querySelectorAll('tr'));
    var aviso = document.getElementById('filtro-vazio');

    function normalizar(t) {
        return t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    }

    function filtrar() {
        var termo = normalizar(campo.value.trim());
        var visiveis = 0;
        linhas.forEach(function (linha) {
            var mostrar = normalizar(linha.textContent).indexOf(termo) !== -1;
            linha.style.display = mostrar ? '' : 'none';
            if (mostrar) visiveis++;
        });
        if (aviso) aviso.hidden = visiveis !== 0;
    }

    function ordenarLinhas() {
        var modo = ordenar.value;
        var porNome = function (a, b) { return a.dataset.nome.localeCompare(b.dataset.nome, 'pt'); };

        var lista = linhas.slice().sort(function (a, b) {
            switch (modo) {
                case 'nome-asc':   return porNome(a, b);
                case 'nome-desc':  return porNome(b, a);
                case 'preco-asc':  return (parseFloat(a.dataset.preco) - parseFloat(b.dataset.preco)) || porNome(a, b);
                case 'preco-desc': return (parseFloat(b.dataset.preco) - parseFloat(a.dataset.preco)) || porNome(a, b);
                default:           return parseInt(a.dataset.ordem, 10) - parseInt(b.dataset.ordem, 10);
            }
        });
        lista.forEach(function (linha) { corpo.appendChild(linha); });
    }

    if (campo) campo.addEventListener('input', filtrar);
    if (ordenar) ordenar.addEventListener('change', ordenarLinhas);
}

var TAMANHO_MAX_IMAGEM = 2 * 1024 * 1024;   
var MESES = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
var DIAS_SEMANA = ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'];
var NOMES_PAGAMENTO = { local: 'Dinheiro no local', online: 'Online (cartão)' };

function lerISO(txt) {
    var p = txt.split('-');
    return new Date(+p[0], +p[1] - 1, +p[2], 12, 0, 0);
}
function paraISO(d) {
    var m = d.getMonth() + 1, dia = d.getDate();
    return d.getFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (dia < 10 ? '0' : '') + dia;
}
function chaveMes(d) {
    var m = d.getMonth() + 1;
    return d.getFullYear() + '-' + (m < 10 ? '0' : '') + m;
}

/* 22.5 -> "22,50 €" */
function euros(n) {
    return n.toFixed(2).replace('.', ',') + ' €';
}

function cartaoValido(numero) {
    var n = numero.replace(/\D/g, '');
    if (n.length < 13 || n.length > 19) return false;
    var soma = 0, alt = false;
    for (var i = n.length - 1; i >= 0; i--) {
        var d = parseInt(n.charAt(i), 10);
        if (alt) { d *= 2; if (d > 9) d -= 9; }
        soma += d;
        alt = !alt;
    }
    return soma % 10 === 0;
}

function iniciarMarcacoes() {
    var form = document.getElementById('form-marcacao');
    if (!form) return;

    var selServico = document.getElementById('servico');
    var campoData = document.getElementById('data');      
    var campoHora = document.getElementById('hora');      
    var agenda = document.getElementById('agenda');
    var calEl = document.getElementById('calendario');
    var horEl = document.getElementById('horarios');
    var info = document.getElementById('info-servico');
    var inputImagem = document.getElementById('imagem');
    var previa = document.getElementById('previa-imagem');
    var imgPrevia = previa.querySelector('img');
    var blocoOnline = document.getElementById('pagamento-online');

    var hoje = lerISO(agenda.getAttribute('data-hoje'));       
    var limite = lerISO(agenda.getAttribute('data-limite'));
    var mesVisivel = campoData.value ? lerISO(campoData.value) : hoje;
    mesVisivel = new Date(mesVisivel.getFullYear(), mesVisivel.getMonth(), 1, 12);
    var cacheMeses = {};          
    var pedidoMes = 0, pedidoHoras = 0;
    var horaInicial = agenda.getAttribute('data-hora') || '';
    var validacao = ligarValidacao({
        servico: function (v) { return v === '' ? 'Selecione o serviço.' : ''; },
        nome: function (v) { return nomeValido(v) ? '' : 'Indique o seu nome completo (só letras, mínimo 3 caracteres).'; },
        email: function (v) { return emailValido(v) ? '' : 'Indique um email válido (ex.: nome@email.com).'; },
        telefone: function (v) { return telefoneValido(v) ? '' : 'Indique um contacto telefónico válido (9 a 13 dígitos).'; },
        observacoes: function (v) { return v.length > 300 ? 'As observações não podem ter mais de 300 caracteres.' : ''; },
        imagem: function (v, campo) {
            var f = campo.files && campo.files[0];
            if (!f) return '';
            if (!/^image\/(jpeg|png|webp)$/.test(f.type)) return 'Formato não suportado. Use JPG, PNG ou WebP.';
            if (f.size > TAMANHO_MAX_IMAGEM) return 'A imagem não pode ter mais de 2 MB.';
            return '';
        }
    });

    var validacaoCartao = ligarValidacao({
        cartao_nome: function (v) { return nomeValido(v) ? '' : 'Indique o nome que aparece no cartão.'; },
        cartao_numero: function (v) { return cartaoValido(v) ? '' : 'Número de cartão inválido.'; },
        cartao_validade: function (v) {
            var m = /^(0[1-9]|1[0-2])\s*\/\s*(\d{2})$/.exec(v.trim());
            if (!m) return 'Use o formato MM/AA.';
            var fim = new Date(2000 + parseInt(m[2], 10), parseInt(m[1], 10), 0, 23, 59, 59);   // último dia do mês
            return fim < new Date() ? 'O cartão está fora de validade.' : '';
        },
        cartao_cvv: function (v) { return /^\d{3,4}$/.test(v.trim()) ? '' : 'CVV inválido (3 ou 4 dígitos).'; }
    });

    contadorCaracteres(document.getElementById('observacoes'), 300);

    var campoNumero = document.getElementById('cartao_numero');
    var campoValidade = document.getElementById('cartao_validade');
    var campoCvv = document.getElementById('cartao_cvv');
    campoNumero.addEventListener('input', function () {
        var d = campoNumero.value.replace(/\D/g, '').slice(0, 19);
        campoNumero.value = d.replace(/(.{4})/g, '$1 ').trim();
    });
    campoValidade.addEventListener('input', function () {
        var d = campoValidade.value.replace(/\D/g, '').slice(0, 4);
        campoValidade.value = d.length > 2 ? d.slice(0, 2) + '/' + d.slice(2) : d;
    });
    campoCvv.addEventListener('input', function () {
        campoCvv.value = campoCvv.value.replace(/\D/g, '').slice(0, 4);
    });

    function erroAgenda(texto) {
        var passo = agenda.parentNode;
        var aviso = passo.querySelector('.msg-erro.erro-agenda');
        if (!aviso) {
            aviso = document.createElement('span');
            aviso.className = 'msg-erro erro-agenda';
            aviso.setAttribute('role', 'alert');
            passo.appendChild(aviso);
        }
        aviso.textContent = texto;
        var antigos = passo.querySelectorAll('.msg-erro:not(.erro-agenda)');
        for (var i = 0; i < antigos.length; i++) antigos[i].textContent = '';
    }

    function pagamentoAtual() {
        return form.querySelector('input[name="pagamento"]:checked').value;
    }

    function atualizarResumo() {
        var op = selServico.options[selServico.selectedIndex];
        var temServico = op && op.value !== '';
        var d = campoData.value ? lerISO(campoData.value) : null;

        document.getElementById('res-servico').textContent = temServico ? op.getAttribute('data-nome') : '—';
        document.getElementById('res-data').textContent = d ? ('0' + d.getDate()).slice(-2) + '/' + ('0' + (d.getMonth() + 1)).slice(-2) + '/' + d.getFullYear() : '—';
        document.getElementById('res-hora').textContent = campoHora.value || '—';
        document.getElementById('res-duracao').textContent = temServico ? op.getAttribute('data-duracao') : '—';
        document.getElementById('res-preco').textContent = temServico ? op.getAttribute('data-preco') : '—';
        document.getElementById('res-pagamento').textContent = NOMES_PAGAMENTO[pagamentoAtual()];
        var precoNum = temServico ? parseFloat(op.getAttribute('data-preco-num')) : 0;
        var desconto = parseInt(form.getAttribute('data-desconto'), 10) || 0;
        var total = Math.round(precoNum * (100 - desconto)) / 100;
        document.getElementById('total-pagar').textContent = temServico ? (desconto > 0 ? euros(total) : op.getAttribute('data-preco')) : '—';
        if (desconto > 0) {
            document.getElementById('res-desconto').textContent = temServico ? '− ' + euros(precoNum - total) : '—';
            document.getElementById('res-total').textContent = temServico ? euros(total) : '—';
        }

        if (temServico) {
            info.hidden = false;
            info.textContent = 'Duração: ' + op.getAttribute('data-duracao') + ' · Disponível: ' + op.getAttribute('data-horario');
        } else {
            info.hidden = true;
        }
    }

    /* ---------- Calendário ---------- */
    function estadosDoMes() {
        return cacheMeses[selServico.value + '|' + chaveMes(mesVisivel)] || null;
    }

    function desenharCalendario(aCarregar) {
        var estados = estadosDoMes();
        var temServico = selServico.value !== '';
        calEl.innerHTML = '';
        calEl.className = 'calendario' + (temServico ? '' : ' sem-servico') + (aCarregar ? ' a-carregar' : '');

        var cab = document.createElement('div');
        cab.className = 'cal-cabecalho';
        var ant = document.createElement('button');
        ant.type = 'button';
        ant.className = 'cal-nav';
        ant.setAttribute('aria-label', 'Mês anterior');
        ant.textContent = '‹';
        ant.disabled = mesVisivel.getFullYear() * 12 + mesVisivel.getMonth() <= hoje.getFullYear() * 12 + hoje.getMonth();
        var seg = document.createElement('button');
        seg.type = 'button';
        seg.className = 'cal-nav';
        seg.setAttribute('aria-label', 'Mês seguinte');
        seg.textContent = '›';
        seg.disabled = mesVisivel.getFullYear() * 12 + mesVisivel.getMonth() >= limite.getFullYear() * 12 + limite.getMonth();
        var titulo = document.createElement('strong');
        titulo.textContent = MESES[mesVisivel.getMonth()] + ' ' + mesVisivel.getFullYear();
        ant.addEventListener('click', function () { mudarMes(-1); });
        seg.addEventListener('click', function () { mudarMes(1); });
        cab.appendChild(ant);
        cab.appendChild(titulo);
        cab.appendChild(seg);
        calEl.appendChild(cab);

        var grelha = document.createElement('div');
        grelha.className = 'cal-grelha';
        DIAS_SEMANA.forEach(function (nome) {
            var c = document.createElement('span');
            c.className = 'cal-semana';
            c.textContent = nome;
            grelha.appendChild(c);
        });

        var primeiro = new Date(mesVisivel.getFullYear(), mesVisivel.getMonth(), 1, 12);
        var vazios = (primeiro.getDay() + 6) % 7;                 
        for (var i = 0; i < vazios; i++) {
            var v = document.createElement('span');
            v.className = 'cal-vazio';
            grelha.appendChild(v);
        }
        var ultimo = new Date(mesVisivel.getFullYear(), mesVisivel.getMonth() + 1, 0, 12).getDate();
        for (var dia = 1; dia <= ultimo; dia++) {
            var data = new Date(mesVisivel.getFullYear(), mesVisivel.getMonth(), dia, 12);
            var iso = paraISO(data);
            var estado;
            if (data < hoje) estado = 'passado';                  
            else if (data > limite) estado = 'longe';
            else if (!temServico || !estados) estado = 'espera';
            else estado = estados[iso] || 'fechado';

            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'cal-dia dia-' + estado;
            b.textContent = String(dia);
            b.setAttribute('data-data', iso);
            if (iso === paraISO(hoje)) b.className += ' dia-hoje';
            if (iso === campoData.value) { b.className += ' dia-sel'; b.setAttribute('aria-pressed', 'true'); }
            var legenda = { livre: 'livre', esgotado: 'esgotado', fechado: 'fechado', passado: 'já passou', longe: 'demasiado longe', espera: 'escolha primeiro o serviço' }[estado];
            b.setAttribute('aria-label', dia + ' de ' + MESES[mesVisivel.getMonth()] + ', ' + legenda);
            b.title = legenda.charAt(0).toUpperCase() + legenda.slice(1);
            if (estado !== 'livre') {
                b.disabled = true;
            } else {
                b.addEventListener('click', escolherDia);
            }
            grelha.appendChild(b);
        }
        calEl.appendChild(grelha);
    }

    function mudarMes(delta) {
        mesVisivel = new Date(mesVisivel.getFullYear(), mesVisivel.getMonth() + delta, 1, 12);
        carregarMes();
    }

    function carregarMes() {
        if (!selServico.value) { desenharCalendario(false); return; }
        var chave = selServico.value + '|' + chaveMes(mesVisivel);
        if (cacheMeses[chave]) { desenharCalendario(false); return; }
        var meu = ++pedidoMes;
        desenharCalendario(true);
        fetch('marcacoes.php?acao=mes&servico=' + encodeURIComponent(selServico.value) + '&mes=' + chaveMes(mesVisivel), {
            headers: { 'Accept': 'application/json' }, credentials: 'same-origin'
        })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (meu !== pedidoMes) return;
                if (res.ok) cacheMeses[chave] = res.dias;
                desenharCalendario(false);
            })
            .catch(function () {
                if (meu !== pedidoMes) return;
                desenharCalendario(false);
                erroAgenda('Não foi possível carregar o calendário. Tente novamente.');
            });
    }

    function mensagemHoras(texto) {
        horEl.innerHTML = '';
        var p = document.createElement('p');
        p.className = 'horarios-vazio';
        p.textContent = texto;
        horEl.appendChild(p);
    }

    function escolherDia(e) {
        campoData.value = e.currentTarget.getAttribute('data-data');
        campoHora.value = '';
        horaInicial = '';
        erroAgenda('');
        desenharCalendario(false);
        atualizarResumo();
        carregarHoras();
    }

    function carregarHoras() {
        if (!selServico.value) { mensagemHoras('Escolha o serviço e depois o dia no calendário.'); return; }
        if (!campoData.value) { mensagemHoras('Clique num dia livre do calendário para ver as horas.'); return; }
        var meu = ++pedidoHoras;
        mensagemHoras('A carregar horas...');
        fetch('marcacoes.php?acao=horas&servico=' + encodeURIComponent(selServico.value) + '&data=' + encodeURIComponent(campoData.value), {
            headers: { 'Accept': 'application/json' }, credentials: 'same-origin'
        })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (meu !== pedidoHoras) return;
                if (!res.ok) {
                    campoData.value = '';
                    campoHora.value = '';
                    desenharCalendario(false);
                    atualizarResumo();
                    mensagemHoras(res.erro);
                    return;
                }
                desenharHoras(res);
            })
            .catch(function () {
                if (meu !== pedidoHoras) return;
                mensagemHoras('Não foi possível carregar as horas. Tente novamente.');
            });
    }

    function desenharHoras(res) {
        horEl.innerHTML = '';
        var titulo = document.createElement('h4');
        titulo.className = 'horarios-titulo';
        titulo.textContent = res.dataTexto.charAt(0).toUpperCase() + res.dataTexto.slice(1);
        horEl.appendChild(titulo);

        var grelha = document.createElement('div');
        grelha.className = 'slots';
        var horaPreservada = campoHora.value || horaInicial;
        campoHora.value = '';
        res.horas.forEach(function (h) {
            var b = document.createElement('button');
            b.type = 'button';
            b.setAttribute('data-hora', h.hora);
            b.textContent = h.hora;
            if (h.livre) {
                b.className = 'slot slot-livre';
                b.addEventListener('click', escolherHora);
                if (h.hora === horaPreservada) {
                    b.className += ' slot-sel';
                    b.setAttribute('aria-pressed', 'true');
                    campoHora.value = h.hora;
                }
            } else {
                b.className = 'slot slot-esgotado';
                b.disabled = true;
                var nota = document.createElement('small');
                nota.textContent = h.motivo === 'passou' ? 'Já passou' : 'Esgotado';
                b.appendChild(nota);
            }
            grelha.appendChild(b);
        });
        horEl.appendChild(grelha);
        horaInicial = '';
        atualizarResumo();
    }

    function escolherHora(e) {
        var botoes = horEl.querySelectorAll('.slot-livre');
        for (var i = 0; i < botoes.length; i++) {
            botoes[i].classList.remove('slot-sel');
            botoes[i].removeAttribute('aria-pressed');
        }
        e.currentTarget.classList.add('slot-sel');
        e.currentTarget.setAttribute('aria-pressed', 'true');
        campoHora.value = e.currentTarget.getAttribute('data-hora');
        erroAgenda('');
        atualizarResumo();
    }

    selServico.addEventListener('change', function () {
        campoData.value = '';
        campoHora.value = '';
        horaInicial = '';
        cacheMeses = {};
        atualizarResumo();
        carregarMes();
        carregarHoras();
    });

    function atualizarPagamento() {
        blocoOnline.hidden = pagamentoAtual() !== 'online';
        atualizarResumo();
    }
    var radios = form.querySelectorAll('input[name="pagamento"]');
    for (var r = 0; r < radios.length; r++) radios[r].addEventListener('change', atualizarPagamento);

    function limparPrevia() {
        if (imgPrevia.src && imgPrevia.src.indexOf('blob:') === 0) URL.revokeObjectURL(imgPrevia.src);
        imgPrevia.removeAttribute('src');
        previa.hidden = true;
    }

    inputImagem.addEventListener('change', function () {
        limparPrevia();
        var f = inputImagem.files && inputImagem.files[0];
        if (f && /^image\/(jpeg|png|webp)$/.test(f.type) && f.size <= TAMANHO_MAX_IMAGEM) {
            imgPrevia.src = URL.createObjectURL(f);
            previa.hidden = false;
        }
    });

    document.getElementById('remover-imagem').addEventListener('click', function () {
        inputImagem.value = '';
        limparPrevia();
        mostrarErroCampo(inputImagem, '');
    });

    form.addEventListener('submit', function (e) {
        var primeiroErro = validacao.validarTodos();

        var erroDia = '';
        if (!campoData.value) erroDia = 'Escolha o dia no calendário.';
        else if (!campoHora.value) erroDia = 'Escolha a hora.';
        erroAgenda(erroDia);
        if (erroDia && !primeiroErro) primeiroErro = calEl.querySelector('.cal-dia:not([disabled])') || calEl;

        if (pagamentoAtual() === 'online') {
            var erroCartao = validacaoCartao.validarTodos();
            if (erroCartao && !primeiroErro) primeiroErro = erroCartao;
        }

        if (primeiroErro) {
            e.preventDefault();
            if (primeiroErro.scrollIntoView) primeiroErro.scrollIntoView({ block: 'center', behavior: 'smooth' });
            if (primeiroErro.focus) primeiroErro.focus({ preventScroll: true });
        }
    });
    protegerEnvio(form);

    atualizarResumo();
    carregarMes();
    if (campoData.value && selServico.value) carregarHoras();
    else carregarHoras();
}

function iniciarRegisto() {
    var form = document.getElementById('form-registo');
    if (!form) return;

    var password = document.getElementById('password');
    var password2 = document.getElementById('password2');
    var hoje = new Date();

    ligarMostrarPassword(password);
    ligarMostrarPassword(password2);

    var forca = document.createElement('div');
    forca.className = 'forca-pass';
    forca.innerHTML = '<div class="forca-barra"><span></span></div><small></small>';
    password.closest('.grupo-form').appendChild(forca);
    var barra = forca.querySelector('.forca-barra span');
    var textoForca = forca.querySelector('small');

    function calcularForca(v) {
        var pontos = 0;
        if (v.length >= 8) pontos++;
        if (v.length >= 12) pontos++;
        if (/[a-z]/.test(v) && /[A-Z]/.test(v)) pontos++;
        if (/\d/.test(v)) pontos++;
        if (/[^A-Za-z0-9]/.test(v)) pontos++;
        return pontos;
    }

    var validacao = ligarValidacao({
        nome: function (v) { return nomeValido(v) ? '' : 'Indique o seu nome completo (só letras, mínimo 3 caracteres).'; },
        email: function (v) { return emailValido(v) ? '' : 'Indique um email válido (ex.: nome@email.com).'; },
        telefone: function (v) { return telefoneValido(v) ? '' : 'Indique um telemóvel válido (9 a 13 dígitos).'; },
        nascimento: function (v) {
            if (v === '') return 'Indique a data de nascimento.';
            var p = v.split('-');
            var d = new Date(+p[0], +p[1] - 1, +p[2]);
            if (isNaN(d.getTime())) return 'Data inválida.';
            if (d > hoje) return 'A data de nascimento não pode estar no futuro.';
            var idade = hoje.getFullYear() - d.getFullYear();
            if (hoje < new Date(hoje.getFullYear(), d.getMonth(), d.getDate())) idade--;
            if (idade > 120) return 'Data inválida.';
            if (idade < 16) return 'É necessário ter pelo menos 16 anos para criar conta.';
            return '';
        },
        password: function (v) {
            return passwordValida(v) ? '' : 'A palavra-passe deve ter pelo menos 8 caracteres, com letras e números.';
        },
        password2: function (v) { return v === password.value ? '' : 'As palavras-passe não coincidem.'; },
        termos: function (marcado) { return marcado ? '' : 'Tem de aceitar os termos para continuar.'; }
    });

    password.addEventListener('input', function () {
        var v = password.value;
        var pontos = v === '' ? 0 : calcularForca(v);
        var nivel = pontos <= 1 ? 1 : (pontos <= 3 ? 2 : 3);
        barra.style.width = (pontos * 20) + '%';
        barra.className = v === '' ? '' : 'forca-' + nivel;
        textoForca.textContent = v === '' ? '' : 'Força: ' + ['', 'fraca', 'média', 'forte'][nivel];
        if (password2.value !== '') validacao.validar('password2');
    });

    form.addEventListener('submit', function (e) {
        var primeiroErro = validacao.validarTodos();
        if (primeiroErro) {
            e.preventDefault();
            primeiroErro.focus();
        }
    });
    protegerEnvio(form);
}

function iniciarLogin() {
    var form = document.getElementById('form-login');
    if (!form) return;

    ligarMostrarPassword(document.getElementById('password'));

    var validacao = ligarValidacao({
        email: function (v) { return emailValido(v) ? '' : 'Indique um email válido.'; },
        password: function (v) { return v === '' ? 'Indique a palavra-passe.' : ''; }
    });

    form.addEventListener('submit', function (e) {
        var primeiroErro = validacao.validarTodos();
        if (primeiroErro) {
            e.preventDefault();
            primeiroErro.focus();
        }
    });
    protegerEnvio(form);
}

function iniciarPerfil() {
    var formDados = document.getElementById('form-dados');
    var formPass = document.getElementById('form-password');

    if (formDados) {
        var validacaoDados = ligarValidacao({
            nome: function (v) { return nomeValido(v) ? '' : 'Indique o seu nome completo (só letras, mínimo 3 caracteres).'; },
            telefone: function (v) { return telefoneValido(v) ? '' : 'Indique um telemóvel válido (9 a 13 dígitos).'; }
        });
        formDados.addEventListener('submit', function (e) {
            var erro = validacaoDados.validarTodos();
            if (erro) { e.preventDefault(); erro.focus(); }
        });
    }

    if (formPass) {
        var atual = document.getElementById('atual');
        var nova = document.getElementById('nova');
        var nova2 = document.getElementById('nova2');
        [atual, nova, nova2].forEach(ligarMostrarPassword);

        var validacaoPass = ligarValidacao({
            atual: function (v) { return v === '' ? 'Indique a palavra-passe atual.' : ''; },
            nova: function (v) {
                if (!passwordValida(v)) return 'A palavra-passe deve ter pelo menos 8 caracteres, com letras e números.';
                return v === atual.value ? 'A nova palavra-passe tem de ser diferente da atual.' : '';
            },
            nova2: function (v) { return v === nova.value ? '' : 'As palavras-passe não coincidem.'; }
        });
        formPass.addEventListener('submit', function (e) {
            var erro = validacaoPass.validarTodos();
            if (erro) { e.preventDefault(); erro.focus(); }
        });
    }
}

function iniciarConfirmacoes() {
    document.querySelectorAll('form[data-confirmar]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm(form.getAttribute('data-confirmar'))) e.preventDefault();
        });
    });
}

function iniciarVoltarAoTopo() {
    var botao = document.createElement('button');
    botao.type = 'button';
    botao.className = 'btn-topo';
    botao.setAttribute('aria-label', 'Voltar ao topo');
    botao.textContent = '↑';
    document.body.appendChild(botao);

    window.addEventListener('scroll', function () {
        botao.classList.toggle('visivel', window.scrollY > 300);
    });
    botao.addEventListener('click', function () {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}

function iniciarCaixasPagamento() {
    var form = document.getElementById('form-pagos');
    if (!form) return;
    var botao = document.getElementById('btn-guardar-pagos');
    var info = document.getElementById('info-pagos');
    var caixas = document.querySelectorAll('input[type="checkbox"][data-original]');
    var textoInicial = info.textContent;

    function atualizar() {
        var alteradas = 0;
        caixas.forEach(function (caixa) {
            var rotulo = caixa.closest('.caixa-pago');
            rotulo.querySelector('.caixa-texto').textContent = caixa.checked ? 'Pago' : 'Por pagar';
            if ((caixa.checked ? '1' : '0') !== caixa.getAttribute('data-original')) alteradas++;
        });
        botao.disabled = alteradas === 0;
        form.classList.toggle('com-alteracoes', alteradas > 0);
        info.textContent = alteradas === 0
            ? textoInicial
            : alteradas + (alteradas === 1 ? ' alteração por guardar' : ' alterações por guardar') + ' — carregue em «Confirmar alterações».';
    }

    caixas.forEach(function (caixa) { caixa.addEventListener('change', atualizar); });
    atualizar();
}
