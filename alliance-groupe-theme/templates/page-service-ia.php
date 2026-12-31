<?php
/**
 * Template Name: Service — IA & Automatisation
 */
get_header();
?>

<main>
    <section class="ag-hero" style="min-height:60vh;">
        <div class="ag-hero__bg">
            <div class="ag-hero__orb ag-hero__orb--1"></div>
        </div>
        <div class="ag-hero__content">
            <span class="ag-tag ag-anim" data-anim="tag">IA & Automatisation</span>
            <h1 class="ag-hero__title">
                <span class="ag-line">L'<em>intelligence artificielle</em></span>
                <span class="ag-line">au service de votre croissance</span>
            </h1>
            <p class="ag-hero__sub">Chatbots, automatisation des process, analyse de données — intégrez l'IA pour gagner du temps et de l'argent.</p>
        </div>
    </section>

    <section class="ag-section ag-section--graphite">
        <div class="ag-container">
            <span class="ag-tag ag-anim" data-anim="tag">Concrètement</span>
            <h2 class="ag-section__title ag-anim" data-anim="title">Ce que vous <em>recevez</em></h2>
            <div class="ag-gains__grid">
                <div class="ag-gain-card ag-anim" data-anim="gain">
                    <div class="ag-gain-card__value">24 h/24</div>
                    <div class="ag-gain-card__label">Un assistant qui répond</div>
                    <div class="ag-gain-card__desc">Il accueille vos visiteurs, répond aux questions courantes et prend leurs coordonnées.</div>
                </div>
                <div class="ag-gain-card ag-anim" data-anim="gain">
                    <div class="ag-gain-card__value">Vos tâches</div>
                    <div class="ag-gain-card__label">Automatisées une par une</div>
                    <div class="ag-gain-card__desc">Relances, tri des demandes, rapports : on commence par celle qui vous prend le plus de temps.</div>
                </div>
                <div class="ag-gain-card ag-anim" data-anim="gain">
                    <div class="ag-gain-card__value">Vos outils</div>
                    <div class="ag-gain-card__label">Reliés entre eux</div>
                    <div class="ag-gain-card__desc">Agenda, messagerie, CRM : l'information n'est saisie qu'une fois.</div>
                </div>
            </div>
        </div>
    </section>

    <section class="ag-parallax" style="background-image:url('<?php echo esc_url( get_stylesheet_directory_uri() . "/assets/images/cities/marrakech-1.jpg" ); ?>');">
        <div class="ag-parallax__overlay"></div>
        <div class="ag-parallax__content ag-anim" data-anim="parallax-text">
            <p class="ag-parallax__quote">"L'IA ne remplace pas l'humain. Elle le libère pour qu'il se concentre sur ce qui compte vraiment."</p>
        </div>
    </section>

    <section class="ag-section ag-section--marbre">
        <div class="ag-container">
            <div class="ag-sdetail">
                <div>
                    <span class="ag-tag ag-anim" data-anim="tag">En détail</span>
                    <h2 class="ag-section__title ag-anim" data-anim="title">Nos solutions <em>IA</em></h2>
                    <p class="ag-about__text ag-anim" data-anim="desc">De la conception à l'intégration, nous créons des solutions IA sur-mesure adaptées à votre métier.</p>
                    <ul class="ag-sdetail__checklist">
                        <li>Chatbots intelligents pour le service client</li>
                        <li>Automatisation des workflows (Zapier, Make, n8n)</li>
                        <li>Analyse prédictive de données</li>
                        <li>Personnalisation dynamique du contenu</li>
                        <li>Intégration CRM automatisée</li>
                        <li>Génération de contenu assistée par IA</li>
                    </ul>
                </div>
                <div class="ag-sdetail__visual ag-sdetail__visual--grid">
                    <div class="ag-sdetail__feat"><strong>Chatbots IA</strong><span>24/7 actifs</span></div>
                    <div class="ag-sdetail__feat"><strong>Workflows</strong><span>Automatisés</span></div>
                    <div class="ag-sdetail__feat"><strong>Analytics</strong><span>Prédictifs</span></div>
                    <div class="ag-sdetail__feat"><strong>Intégrations</strong><span>CRM, API</span></div>
                    <div class="ag-sdetail__feat"><strong>Emails</strong><span>Auto-réponse</span></div>
                    <div class="ag-sdetail__feat"><strong>IA générative</strong><span>Contenu auto</span></div>
                </div>
            </div>
        </div>
    </section>

    <section class="ag-section ag-section--or">
        <div class="ag-container">
            <div class="ag-client ag-anim" data-anim="card">
                <span class="ag-client__tag">Étude de cas</span>
                <h3 class="ag-client__title">Anna Photo — Photographe à Nantes</h3>
                <p class="ag-client__text">Réservation en ligne et messagerie instantanée intégrées au site : une séance se cale sans échange de mails, et une question trouve sa réponse pendant que le visiteur est encore là. La photographe garde son temps pour son métier.</p>
                <div class="ag-client__stats">
                    <span class="ag-client__stat">Réservation en ligne</span>
                    <span class="ag-client__stat">Messagerie instantanée</span>
                    <span class="ag-client__stat">31 articles publiés</span>
                </div>
            </div>
        </div>
    </section>

    <?php get_template_part('template-parts/cta'); ?>
</main>

<!-- Detail exhaustif (livrables, process, tarifs, FAQ) -->
<?php if ( function_exists( 'ag_get_service_detail' ) ) { $GLOBALS['ag_service_detail'] = ag_get_service_detail( 'ia' ); get_template_part( 'template-parts/service-detail' ); } ?>

<!-- CTA audit gratuit (strategie funnel) -->
<?php get_template_part( 'template-parts/audit-cta' ); ?>

<?php get_footer(); ?>
