<?php
/**
 * Regista as taxonomias/CPTs do tema como traduzíveis no Polylang. Por
 * padrão o Polylang só trata como traduzíveis 'post'/'page' e as taxonomias
 * nativas 'category'/'post_tag' — qualquer CPT ou taxonomia customizada
 * (registrados em post-types.php) fica de fora até ser adicionado aqui.
 * Feito em código (não pela tela Configurações > Idiomas do wp-admin) pra
 * ficar versionado com o tema, mesmo padrão já usado pros campos ACF.
 *
 * Precisa ser registado cedo (doc do próprio Polylang: "in a function hooked
 * to 'plugins_loaded' or directly in functions.php") — por isso o require
 * direto sem esperar nenhum hook.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'pll_get_taxonomies',
	function ( $taxonomies ) {
		$taxonomies['categoria_noticia'] = 'categoria_noticia';
		$taxonomies['tipo_publicacao']   = 'tipo_publicacao';
		$taxonomies['tipo_video']        = 'tipo_video';
		return $taxonomies;
	}
);

add_filter(
	'pll_get_post_types',
	function ( $post_types ) {
		$post_types['evento']      = 'evento';
		$post_types['publicacao']  = 'publicacao';
		$post_types['membro_rede'] = 'membro_rede';
		$post_types['memorial']    = 'memorial';
		// 'noticia' e os 4 abaixo são CPTs reais do backend (mu-plugin do
		// Marcelo) que o tema passou a consumir em 2026-08-12 — nenhum vem
		// traduzível de graça (só 'post'/'page' + taxonomias nativas vêm por
		// padrão), precisa listar aqui como qualquer outro CPT customizado.
		$post_types['noticia']             = 'noticia';
		$post_types['diretoria']           = 'diretoria';
		$post_types['area_atuacao']        = 'area_atuacao';
		$post_types['beneficio_associado'] = 'beneficio_associado';
		$post_types['portaria']            = 'portaria';
		// CPTs do tema criados 2026-08-12 pra substituir repeaters (sem ACF PRO).
		$post_types['conselho_fiscal']     = 'conselho_fiscal';
		$post_types['apoio_permanente']    = 'apoio_permanente';
		$post_types['evento_documento']    = 'evento_documento';
		$post_types['evento_colaboracao']  = 'evento_colaboracao';
		$post_types['comunicado']          = 'comunicado';
		$post_types['parceiro']            = 'parceiro';
		$post_types['video']               = 'video';
		return $post_types;
	}
);
