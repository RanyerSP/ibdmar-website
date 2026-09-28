/**
 * Pré-visualização de imagem nos formulários do Administrativo.
 *
 * Funciona em qualquer campo de arquivo dentro de um .ibdmar-admin__upload
 * (Capa de notícia/livro/podcast/evento, avatar da Rede, logo de colaboração,
 * galeria de fotos do evento, comprovante do associado…) sem precisar de JS
 * novo em cada template: o script varre a página, acha os inputs e monta o
 * preview sozinho. Tudo local no navegador, via URL.createObjectURL() — nada
 * sobe pro servidor antes de clicar em "Salvar".
 *
 * Arquivo que não é imagem (PDF do comprovante, por exemplo) mostra só o nome,
 * pra confirmar que o arquivo certo foi selecionado.
 *
 * Um input com data-ibdmar-preview="off" é ignorado — usado na tela de Livro,
 * que já tem o preview do card do Catálogo logo abaixo.
 */
( function () {
	var settings = window.ibdmarUploadPreview || {};
	var LABEL = settings.label || 'Pré-visualização (ainda não salvo)';

	/**
	 * Esconde/mostra o que o PHP já tinha renderizado (a imagem salva e o
	 * "Nenhuma imagem enviada"), pra não ficar imagem velha e nova juntas.
	 */
	function toggleSaved( box, visible ) {
		var saved = box.querySelectorAll( '.ibdmar-admin__upload-preview, .ibdmar-admin__upload-placeholder' );
		Array.prototype.forEach.call( saved, function ( el ) {
			el.hidden = ! visible;
		} );
	}

	function setup( input ) {
		var box = input.closest( '.ibdmar-admin__upload' );
		if ( ! box ) {
			return;
		}

		var holder = document.createElement( 'div' );
		holder.className = 'ibdmar-admin__upload-new';
		holder.hidden = true;
		box.insertBefore( holder, input );

		// URLs temporárias do arquivo escolhido: precisam ser liberadas na
		// troca seguinte, senão o navegador segura a imagem na memória.
		var urls = [];

		input.addEventListener( 'change', function () {
			urls.forEach( URL.revokeObjectURL );
			urls = [];
			holder.textContent = '';

			var files = input.files ? Array.prototype.slice.call( input.files ) : [];

			if ( ! files.length ) {
				holder.hidden = true;
				toggleSaved( box, true );
				return;
			}

			toggleSaved( box, false );

			var label = document.createElement( 'p' );
			label.className = 'ibdmar-admin__upload-new-label';
			label.textContent = LABEL;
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

				var name = document.createElement( 'span' );
				name.className = 'ibdmar-admin__upload-new-file';
				name.textContent = file.name;
				grid.appendChild( name );
			} );

			holder.appendChild( grid );
			holder.hidden = false;
		} );
	}

	var inputs = document.querySelectorAll( '.ibdmar-admin__upload input[type="file"]:not([data-ibdmar-preview="off"])' );
	Array.prototype.forEach.call( inputs, setup );
} )();
