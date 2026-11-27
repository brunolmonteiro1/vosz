<?php
/**
 * Página da campanha. Variáveis: $campanha, $t (textos), $retorno, $situacao, $pronto.
 *
 * @package vosz-doacoes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$vosz_sugeridos = (array) $campanha['valores_sugeridos'];
$vosz_padrao    = (int) $campanha['valor_padrao'];
$vosz_id_form   = 'vosz-doacao-' . esc_attr( $campanha['id'] );
?>
<div class="vosz-doacao" id="<?php echo esc_attr( $vosz_id_form ); ?>"
	data-campanha="<?php echo esc_attr( $campanha['id'] ); ?>"
	data-retorno="<?php echo esc_attr( $retorno ); ?>"
	data-assinatura="<?php echo esc_attr( Vosz_Doacoes_Protecao::assinar( $retorno ) ); ?>"
	data-minimo="<?php echo esc_attr( $campanha['valor_minimo'] ); ?>"
	data-maximo="<?php echo esc_attr( $campanha['valor_maximo'] ); ?>"
	data-situacao="<?php echo esc_attr( (string) $situacao ); ?>">

	<header class="vosz-doacao__abertura">
		<?php if ( '' !== $t['sobretitulo'] ) : ?>
			<p class="vosz-doacao__sobretitulo"><?php echo esc_html( $t['sobretitulo'] ); ?></p>
		<?php endif; ?>
		<h1 class="vosz-doacao__titulo"><?php echo esc_html( $t['titulo'] ); ?></h1>
		<div class="vosz-doacao__perola" aria-hidden="true"><span></span></div>
		<?php if ( '' !== $t['subtitulo'] ) : ?>
			<p class="vosz-doacao__subtitulo"><?php echo esc_html( $t['subtitulo'] ); ?></p>
		<?php endif; ?>
	</header>

	<?php if ( '' !== $t['apresentacao'] ) : ?>
		<div class="vosz-doacao__texto">
			<?php echo wp_kses_post( wpautop( $t['apresentacao'] ) ); ?>
			<?php if ( '' !== $t['assinatura'] ) : ?>
				<p class="vosz-doacao__assinatura"><?php echo esc_html( $t['assinatura'] ); ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<section class="vosz-doacao__cartao" aria-labelledby="<?php echo esc_attr( $vosz_id_form ); ?>-titulo">

		<?php if ( 'paga' === $situacao ) : ?>
			<div class="vosz-doacao__resultado vosz-doacao__resultado--ok" role="status">
				<h2 id="<?php echo esc_attr( $vosz_id_form ); ?>-titulo">Obrigado!</h2>
				<p><?php echo esc_html( $t['agradecimento'] ); ?></p>
				<p class="vosz-doacao__nota">O recibo do pagamento foi enviado pelo Stripe para o seu e-mail.</p>
			</div>

		<?php elseif ( 'aguardando' === $situacao ) : ?>
			<div class="vosz-doacao__resultado" role="status">
				<h2 id="<?php echo esc_attr( $vosz_id_form ); ?>-titulo">Pagamento em processamento</h2>
				<p>Assim que o banco confirmar o seu Pix, a doação é registrada. Você recebe a confirmação por e-mail.</p>
			</div>

		<?php elseif ( ! $pronto ) : ?>
			<h2 id="<?php echo esc_attr( $vosz_id_form ); ?>-titulo" class="vosz-doacao__h2">Faça sua doação</h2>
			<p class="vosz-doacao__nota">A doação por cartão estará disponível em breve. Enquanto isso, use o Pix abaixo.</p>

		<?php else : ?>
			<div class="vosz-doacao__etapa" data-etapa="valor">
				<h2 id="<?php echo esc_attr( $vosz_id_form ); ?>-titulo" class="vosz-doacao__h2">Escolha o valor da sua doação</h2>
				<?php if ( 'aberta' === $situacao ) : ?>
					<p class="vosz-doacao__aviso" role="alert">O pagamento anterior não foi concluído. Nenhum valor foi cobrado. Você pode tentar de novo.</p>
				<?php endif; ?>

				<div class="vosz-doacao__valores" role="radiogroup" aria-label="Valores sugeridos">
					<?php foreach ( $vosz_sugeridos as $vosz_valor ) : ?>
						<button type="button" class="vosz-doacao__valor" role="radio"
							aria-checked="<?php echo $vosz_valor === $vosz_padrao ? 'true' : 'false'; ?>"
							data-valor="<?php echo esc_attr( $vosz_valor ); ?>">
							<?php echo esc_html( Vosz_Doacoes_Valores::formatar( $vosz_valor ) ); ?>
						</button>
					<?php endforeach; ?>
				</div>

				<label class="vosz-doacao__outro" for="<?php echo esc_attr( $vosz_id_form ); ?>-outro">
					<span class="vosz-doacao__outro-rotulo">Outro valor</span>
					<span class="vosz-doacao__outro-campo">
						<span aria-hidden="true">R$</span>
						<input type="text" inputmode="numeric" autocomplete="off" maxlength="9"
							id="<?php echo esc_attr( $vosz_id_form ); ?>-outro"
							placeholder="<?php echo esc_attr( number_format( $campanha['valor_minimo'] / 100, 0, ',', '.' ) ); ?>"
							aria-describedby="<?php echo esc_attr( $vosz_id_form ); ?>-limites">
					</span>
				</label>
				<p class="vosz-doacao__nota" id="<?php echo esc_attr( $vosz_id_form ); ?>-limites">
					De <?php echo esc_html( Vosz_Doacoes_Valores::formatar( $campanha['valor_minimo'] ) ); ?>
					a <?php echo esc_html( Vosz_Doacoes_Valores::formatar( $campanha['valor_maximo'] ) ); ?><?php echo empty( $campanha['aceita_centavos'] ) ? ', em reais inteiros' : ''; ?>.
				</p>

				<div class="vosz-doacao__armadilha" aria-hidden="true">
					<label>Site <input type="text" name="site" tabindex="-1" autocomplete="off"></label>
				</div>

				<button type="button" class="vosz-doacao__continuar">
					Doar <span class="vosz-doacao__continuar-valor"><?php echo esc_html( Vosz_Doacoes_Valores::formatar( $vosz_padrao ) ); ?></span>
				</button>
			</div>

			<div class="vosz-doacao__etapa" data-etapa="pagamento" hidden>
				<div class="vosz-doacao__resumo">
					<span>Doação de <strong class="vosz-doacao__resumo-valor"></strong></span>
					<button type="button" class="vosz-doacao__alterar">Alterar valor</button>
				</div>
				<div class="vosz-doacao__carregando" role="status">Carregando o pagamento seguro…</div>
				<div class="vosz-doacao__formulario"></div>
			</div>

			<div class="vosz-doacao__etapa vosz-doacao__resultado vosz-doacao__resultado--ok" data-etapa="obrigado" hidden tabindex="-1">
				<h2>Obrigado!</h2>
				<p><?php echo esc_html( $t['agradecimento'] ); ?></p>
				<p class="vosz-doacao__nota">O recibo do pagamento foi enviado pelo Stripe para o seu e-mail.</p>
			</div>

			<p class="vosz-doacao__erro" role="alert" hidden></p>
		<?php endif; ?>

		<p class="vosz-doacao__seguranca">
			Pagamento processado pelo Stripe. O Instituto Vosz não recebe nem guarda os dados do seu cartão.
		</p>
	</section>

	<?php if ( '' !== trim( $t['pix_chave'] ) ) : ?>
		<section class="vosz-doacao__pix" aria-labelledby="<?php echo esc_attr( $vosz_id_form ); ?>-pix">
			<h2 id="<?php echo esc_attr( $vosz_id_form ); ?>-pix" class="vosz-doacao__h2">Prefere fazer um Pix direto?</h2>
			<p class="vosz-doacao__nota">Use a chave abaixo no app do seu banco.</p>
			<div class="vosz-doacao__pix-chave">
				<span class="vosz-doacao__pix-tipo"><?php echo esc_html( $t['pix_tipo'] ); ?></span>
				<code><?php echo esc_html( $t['pix_chave'] ); ?></code>
				<button type="button" class="vosz-doacao__copiar" data-copiar="<?php echo esc_attr( $t['pix_chave'] ); ?>">Copiar chave</button>
			</div>
			<dl class="vosz-doacao__pix-dados">
				<?php if ( '' !== $t['pix_titular'] ) : ?>
					<div><dt>Titular</dt><dd><?php echo esc_html( $t['pix_titular'] ); ?></dd></div>
				<?php endif; ?>
				<?php if ( '' !== $t['pix_banco'] ) : ?>
					<div><dt>Banco</dt><dd><?php echo esc_html( $t['pix_banco'] ); ?></dd></div>
				<?php endif; ?>
			</dl>
		</section>
	<?php elseif ( current_user_can( 'manage_options' ) ) : ?>
		<p class="vosz-doacao__aviso">[Só administradores veem este aviso] Chave Pix direta ainda não preenchida em Vosz Doações → Configurações.</p>
	<?php endif; ?>

	<?php if ( '' !== trim( $t['formulario_mensagens'] ) ) : ?>
		<section class="vosz-doacao__mensagens" aria-labelledby="<?php echo esc_attr( $vosz_id_form ); ?>-msg">
			<h2 id="<?php echo esc_attr( $vosz_id_form ); ?>-msg" class="vosz-doacao__h2">Deixe uma mensagem para o casal</h2>
			<p class="vosz-doacao__nota">As mensagens são entregues só ao casal. Não aparecem no site.</p>
			<?php echo do_shortcode( wp_kses_post( $t['formulario_mensagens'] ) ); ?>
		</section>
	<?php endif; ?>
</div>
