/**
 * Pré-visualização de mídia no Administrativo.
 *
 * Duas coisas num arquivo só:
 *
 * 1. Campo de mídia (.ibdmar-media, ver template-parts/admin/campo-midia.php):
 *    mostra a imagem escolhida DENTRO DO RECORTE que o site público aplica —
 *    cada campo declara a proporção real da caixa dele em data-ratio. Também
 *    lê as dimensões e o peso do arquivo e avisa quando a imagem é pequena
 *    demais (vai sair borrada) ou quando o recorte vai descartar boa parte
 *    dela (o caso do pôster vertical num card horizontal, ver
 *    template-parts/components/card-noticia.php). O botão "Ver imagem
 *    inteira" desenha a área que será cortada.
 *
 * 2. Campo de arquivo simples (.ibdmar-admin__upload — PDF, comprovante):
 *    mostra só o nome do arquivo escolhido, ou uma miniatura se for imagem.
 *
 * Tudo local no navegador (URL.createObjectURL); nada sobe antes de "Salvar".
 */
( function () {
	var t = window.ibdmarUploadPreview || {};
	var txt = function ( chave, padrao ) {
		return t[ chave ] || padrao;
	};

	/* ---------------------------------------------------------------- utils */

	function formatarPeso( bytes ) {
		if ( bytes < 1024 * 1024 ) {
			return Math.max( 1, Math.round( bytes / 1024 ) ) + ' KB';
		}
		return ( bytes / ( 1024 * 1024 ) ).toFixed( 1 ).replace( '.', ',' ) + ' MB';
	}

	function lerProporcao( valor ) {
		var partes = String( valor || '' ).split( '/' );
		var w = parseFloat( partes[0] );
		var h = parseFloat( partes[1] );
		return w > 0 && h > 0 ? w / h : 0;
	}

	/* -------------------------------------------- 1. campo de mídia completo */

	function iniciarCampoMidia( raiz ) {
		var input = raiz.querySelector( '.ibdmar-media__input' );
		var caixa = raiz.querySelector( '[data-ibdmar-dropzone]' );
		var frames = raiz.querySelector( '[data-ibdmar-frames]' );
		var estado = raiz.querySelector( '[data-ibdmar-estado]' );
		var meta = raiz.querySelector( '[data-ibdmar-meta]' );
		var aviso = raiz.querySelector( '[data-ibdmar-aviso]' );
		var status = raiz.querySelector( '[data-ibdmar-status]' );
		var btnRemover = raiz.querySelector( '[data-ibdmar-remover]' );
		var btnModo = raiz.querySelector( '[data-ibdmar-modo]' );

		if ( ! input || ! frames ) {
			return;
		}

		var proporcaoAlvo = lerProporcao( raiz.dataset.ratio );
		var minW = parseInt( raiz.dataset.minW, 10 ) || 0;
		var minH = parseInt( raiz.dataset.minH, 10 ) || 0;
		var fit = raiz.dataset.fit || 'cover';
		var posicao = raiz.dataset.position || 'center';

		var frameOriginal = frames.innerHTML;
		var estadoOriginal = estado ? estado.textContent : '';
		var urls = [];
		var ultimaImagem = null; // { natW, natH } da primeira imagem escolhida

		function limparUrls() {
			urls.forEach( URL.revokeObjectURL );
			urls = [];
		}

		function novoFrame( url, varios ) {
			var frame = document.createElement( 'div' );
			frame.className = 'ibdmar-media__frame' + ( varios ? ' is-multi' : '' );
			if ( raiz.querySelector( '.ibdmar-media__frame--circle' ) ) {
				frame.className += ' ibdmar-media__frame--circle';
			}
			frame.setAttribute( 'data-fit', fit );
			var img = document.createElement( 'img' );
			img.className = 'ibdmar-media__img';
			img.src = url;
			img.alt = '';
			frame.appendChild( img );
			return frame;
		}

		/**
		 * Desenha, sobre o quadro, o que o recorte vai jogar fora. Só faz
		 * sentido com uma imagem e com proporção declarada.
		 */
		function desenharCorte( ligado ) {
			var frame = frames.querySelector( '.ibdmar-media__frame' );
			var img = frame && frame.querySelector( '.ibdmar-media__img' );
			if ( ! frame || ! img || ! ultimaImagem || ! proporcaoAlvo ) {
				return;
			}

			Array.prototype.forEach.call(
				frame.querySelectorAll( '.ibdmar-media__mascara, .ibdmar-media__corte' ),
				function ( el ) { el.remove(); }
			);
			frame.classList.toggle( 'is-inteira', ligado );
			if ( btnModo ) {
				btnModo.setAttribute( 'aria-pressed', ligado ? 'true' : 'false' );
				btnModo.textContent = ligado ? txt( 'verRecorte', 'Ver só o recorte' ) : txt( 'verInteira', 'Ver imagem inteira' );
			}
			if ( ! ligado ) {
				return;
			}

			// Com object-fit:contain a imagem inteira cabe no quadro; a parte
			// que o corte mantém é um retângulo centralizado com a proporção
			// do destino. Em porcentagem do quadro, para não depender de px.
			var propImg = ultimaImagem.natW / ultimaImagem.natH;
			var caixaProp = frame.clientWidth / frame.clientHeight;
			var imgW = propImg >= caixaProp ? 100 : ( propImg / caixaProp ) * 100;
			var imgH = propImg >= caixaProp ? ( caixaProp / propImg ) * 100 : 100;
			var imgLeft = ( 100 - imgW ) / 2;
			var imgTop = ( 100 - imgH ) / 2;

			// Fração da imagem que sobrevive ao recorte.
			var fw = propImg > proporcaoAlvo ? proporcaoAlvo / propImg : 1;
			var fh = propImg > proporcaoAlvo ? 1 : propImg / proporcaoAlvo;

			var corteW = imgW * fw;
			var corteH = imgH * fh;

			// object-position decide de onde o site corta: a capa de livro
			// corta pelo rodapé, arte vertical de notícia pelo topo. Sem
			// isso o quadro mostraria um recorte que o site não faz.
			var sobraX = imgW - corteW;
			var sobraY = imgH - corteH;
			var corteLeft = imgLeft + ( posicao.indexOf( 'left' ) > -1 ? 0 : posicao.indexOf( 'right' ) > -1 ? sobraX : sobraX / 2 );
			var corteTop = imgTop + ( posicao.indexOf( 'top' ) > -1 ? 0 : posicao.indexOf( 'bottom' ) > -1 ? sobraY : sobraY / 2 );

			function mascara( estilo ) {
				var el = document.createElement( 'span' );
				el.className = 'ibdmar-media__mascara';
				Object.keys( estilo ).forEach( function ( k ) { el.style[ k ] = estilo[ k ]; } );
				frame.appendChild( el );
			}

			if ( fw < 1 ) {
				mascara( { left: imgLeft + '%', top: imgTop + '%', width: ( corteLeft - imgLeft ) + '%', height: imgH + '%' } );
				mascara( { left: ( corteLeft + corteW ) + '%', top: imgTop + '%', width: ( imgLeft + imgW - corteLeft - corteW ) + '%', height: imgH + '%' } );
			}
			if ( fh < 1 ) {
				mascara( { left: imgLeft + '%', top: imgTop + '%', width: imgW + '%', height: ( corteTop - imgTop ) + '%' } );
				mascara( { left: imgLeft + '%', top: ( corteTop + corteH ) + '%', width: imgW + '%', height: ( imgTop + imgH - corteTop - corteH ) + '%' } );
			}

			var corte = document.createElement( 'span' );
			corte.className = 'ibdmar-media__corte';
			corte.style.left = corteLeft + '%';
			corte.style.top = corteTop + '%';
			corte.style.width = corteW + '%';
			corte.style.height = corteH + '%';
			frame.appendChild( corte );
		}

		function mostrarAviso( texto, tipo ) {
			if ( ! aviso ) {
				return;
			}
			aviso.textContent = texto;
			aviso.className = 'ibdmar-media__aviso' + ( tipo ? ' is-' + tipo : '' );
			aviso.hidden = ! texto;
			if ( status ) {
				status.textContent = texto;
			}
		}

		function avaliar( file, natW, natH ) {
			var problemas = [];

			// Teto real do servidor (upload_max_filesize/post_max_size, lido no
			// PHP com wp_max_upload_size). Acima disso o WordPress descarta o
			// arquivo em silêncio, então é erro, não aviso.
			var teto = parseInt( t.maxUpload, 10 ) || 0;
			if ( teto && file.size > teto ) {
				mostrarAviso(
					txt( 'avisoTeto', 'O arquivo tem %s e o servidor aceita no máximo %s. Reduza a imagem antes de salvar — do jeito que está, ela não será enviada.' )
						.replace( '%s', formatarPeso( file.size ) )
						.replace( '%s', formatarPeso( teto ) ),
					'erro'
				);
				return;
			}

			if ( minW && minH && ( natW < minW || natH < minH ) ) {
				problemas.push(
					txt( 'avisoPequena', 'A imagem tem %s e o site precisa de pelo menos %s — vai sair borrada.' )
						.replace( '%s', natW + ' × ' + natH + ' px' )
						.replace( '%s', minW + ' × ' + minH + ' px' )
				);
			}

			if ( proporcaoAlvo && 'cover' === fit ) {
				var propImg = natW / natH;
				var sobra = propImg > proporcaoAlvo ? proporcaoAlvo / propImg : propImg / proporcaoAlvo;
				if ( sobra < 0.6 ) {
					problemas.push(
						txt( 'avisoCorte', 'O recorte do site vai descartar cerca de %s da imagem. Confira em "Ver imagem inteira" se nada importante sai.' )
							.replace( '%s', Math.round( ( 1 - sobra ) * 100 ) + '%' )
					);
				}
			}

			if ( file.size > 2 * 1024 * 1024 ) {
				problemas.push(
					txt( 'avisoPeso', 'O arquivo tem %s. Acima de 2 MB a página fica lenta no celular.' )
						.replace( '%s', formatarPeso( file.size ) )
				);
			}

			if ( problemas.length ) {
				mostrarAviso( problemas.join( ' ' ), 'aviso' );
			} else {
				mostrarAviso( txt( 'avisoOk', 'Tamanho e proporção adequados para este espaço.' ), 'ok' );
			}
		}

		function restaurar() {
			limparUrls();
			input.value = '';
			ultimaImagem = null;
			frames.innerHTML = frameOriginal;
			if ( estado ) {
				estado.textContent = estadoOriginal;
				estado.classList.remove( 'is-nova' );
			}
			if ( meta ) {
				meta.hidden = true;
				meta.textContent = '';
			}
			mostrarAviso( '', '' );
			if ( btnRemover ) {
				btnRemover.hidden = true;
			}
			if ( btnModo ) {
				btnModo.hidden = true;
			}
			if ( status ) {
				status.textContent = txt( 'removida', 'Seleção cancelada. A imagem salva foi mantida.' );
			}
		}

		function renderizar( files ) {
			limparUrls();
			ultimaImagem = null;

			var imagens = files.filter( function ( f ) { return 0 === f.type.indexOf( 'image/' ); } );
			var recusados = files.length - imagens.length;

			if ( ! imagens.length ) {
				mostrarAviso( txt( 'naoImagem', 'Esse arquivo não é uma imagem. Envie JPG, PNG ou WebP.' ), 'erro' );
				return;
			}

			frames.innerHTML = '';
			imagens.forEach( function ( file ) {
				var url = URL.createObjectURL( file );
				urls.push( url );
				frames.appendChild( novoFrame( url, imagens.length > 1 ) );
			} );

			if ( estado ) {
				estado.textContent = imagens.length > 1
					? txt( 'novasImagens', 'Novas imagens — ainda não salvas' )
					: txt( 'novaImagem', 'Nova imagem — ainda não salva' );
				estado.classList.add( 'is-nova' );
			}
			if ( btnRemover ) {
				btnRemover.hidden = false;
			}

			var primeira = imagens[0];
			var sonda = new Image();
			sonda.onload = function () {
				ultimaImagem = { natW: sonda.naturalWidth, natH: sonda.naturalHeight };
				if ( meta ) {
					meta.textContent = ( imagens.length > 1 ? imagens.length + ' ' + txt( 'arquivos', 'arquivos' ) + ' · ' : primeira.name + ' · ' ) +
						sonda.naturalWidth + ' × ' + sonda.naturalHeight + ' px · ' + formatarPeso( primeira.size );
					meta.hidden = false;
				}
				if ( 1 === imagens.length ) {
					avaliar( primeira, sonda.naturalWidth, sonda.naturalHeight );
					if ( btnModo && proporcaoAlvo ) {
						btnModo.hidden = false;
					}
				} else if ( recusados ) {
					mostrarAviso( txt( 'algunsRecusados', 'Alguns arquivos foram ignorados por não serem imagens.' ), 'aviso' );
				}
			};
			sonda.src = urls[0];
		}

		input.addEventListener( 'change', function () {
			var files = input.files ? Array.prototype.slice.call( input.files ) : [];
			if ( files.length ) {
				renderizar( files );
			} else {
				restaurar();
			}
		} );

		if ( btnRemover ) {
			btnRemover.addEventListener( 'click', restaurar );
		}

		if ( btnModo ) {
			btnModo.addEventListener( 'click', function () {
				desenharCorte( 'true' !== btnModo.getAttribute( 'aria-pressed' ) );
			} );
		}

		// Arrastar e soltar: o DataTransfer vira o files do input, então o
		// envio continua sendo o do formulário normal.
		if ( caixa && window.DataTransfer ) {
			[ 'dragenter', 'dragover' ].forEach( function ( ev ) {
				caixa.addEventListener( ev, function ( e ) {
					e.preventDefault();
					caixa.classList.add( 'is-dragover' );
				} );
			} );
			[ 'dragleave', 'drop' ].forEach( function ( ev ) {
				caixa.addEventListener( ev, function ( e ) {
					e.preventDefault();
					if ( 'dragleave' === ev && caixa.contains( e.relatedTarget ) ) {
						return;
					}
					caixa.classList.remove( 'is-dragover' );
				} );
			} );
			caixa.addEventListener( 'drop', function ( e ) {
				var dt = e.dataTransfer;
				if ( ! dt || ! dt.files || ! dt.files.length ) {
					return;
				}
				var aceitar = new DataTransfer();
				Array.prototype.forEach.call( dt.files, function ( f, i ) {
					if ( input.multiple || 0 === i ) {
						aceitar.items.add( f );
					}
				} );
				input.files = aceitar.files;
				input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			} );
		}
	}

	/* ------------------------------------- 2. campo de arquivo simples (PDF) */

	function iniciarUploadSimples( input ) {
		var box = input.closest( '.ibdmar-admin__upload' );
		if ( ! box ) {
			return;
		}

		var holder = document.createElement( 'div' );
		holder.className = 'ibdmar-admin__upload-new';
		holder.hidden = true;
		box.insertBefore( holder, input );

		var urls = [];

		function alternarSalvo( visivel ) {
			Array.prototype.forEach.call(
				box.querySelectorAll( '.ibdmar-admin__upload-preview, .ibdmar-admin__upload-placeholder' ),
				function ( el ) { el.hidden = ! visivel; }
			);
		}

		input.addEventListener( 'change', function () {
			urls.forEach( URL.revokeObjectURL );
			urls = [];
			holder.textContent = '';

			var files = input.files ? Array.prototype.slice.call( input.files ) : [];
			if ( ! files.length ) {
				holder.hidden = true;
				alternarSalvo( true );
				return;
			}

			alternarSalvo( false );

			var label = document.createElement( 'p' );
			label.className = 'ibdmar-admin__upload-new-label';
			label.textContent = txt( 'selecionado', 'Arquivo escolhido (ainda não salvo)' );
			holder.appendChild( label );

			var grid = document.createElement( 'div' );
			grid.className = 'ibdmar-admin__upload-new-grid';

			files.forEach( function ( file ) {
				if ( 0 === file.type.indexOf( 'image/' ) ) {
					var url = URL.createObjectURL( file );
					urls.push( url );
					var img = document.createElement( 'img' );
					img.className = 'ibdmar-admin__upload-new-img';
					img.src = url;
					img.alt = file.name;
					grid.appendChild( img );
					return;
				}
				var nome = document.createElement( 'span' );
				nome.className = 'ibdmar-admin__upload-new-file';
				nome.textContent = file.name + ' · ' + formatarPeso( file.size );
				grid.appendChild( nome );
			} );

			holder.appendChild( grid );
			holder.hidden = false;
		} );
	}

	/* ------------------------------------------------------------- arranque */

	Array.prototype.forEach.call( document.querySelectorAll( '[data-ibdmar-media]' ), iniciarCampoMidia );
	Array.prototype.forEach.call( document.querySelectorAll( '.ibdmar-admin__upload input[type="file"]' ), iniciarUploadSimples );
} )();
