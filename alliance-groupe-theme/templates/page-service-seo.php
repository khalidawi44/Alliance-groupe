<?php
/**
 * Template Name: Service — SEO
 */
get_header();
?>

<main>
    <section class="ag-hero" style="min-height:60vh;">
        <div class="ag-hero__bg">
            <div class="ag-hero__orb ag-hero__orb--1"></div>
        </div>
        <div class="ag-hero__content">
            <span class="ag-tag ag-anim" data-anim="tag">SEO</span>
            <h1 class="ag-hero__title">
                <span class="ag-line">Être trouvé <em>sur Google</em></span>
                <span class="ag-line">par ceux qui vous cherchent</span>
            </h1>
            <p class="ag-hero__sub">Référencement naturel stratégique pour attirer un trafic qualifié et durable.</p>
        </div>
    </section>

    <section class="ag-section ag-section--graphite">
        <div class="ag-container">
            <span class="ag-tag ag-anim" data-anim="tag">Concrètement</span>
            <h2 class="ag-section__title ag-anim" data-anim="title">Ce que vous <em>recevez</em></h2>
            <div class="ag-gains__grid">
                <div class="ag-gain-card ag-anim" data-anim="gain">
                    <div class="ag-gain-card__value">2 semaines</div>
                    <div class="ag-gain-card__label">Audit complet</div>
                    <div class="ag-gain-card__desc">Technique, contenu, concurrents : vous savez ce qui bloque et par quoi commencer.</div>
                </div>
                <div class="ag-gain-card ag-anim" data-anim="gain">
                    <div class="ag-gain-card__value">12 mois</div>
                    <div class="ag-gain-card__label">Plan de contenu</div>
                    <div class="ag-gain-card__desc">Une page par vraie recherche de vos clients, avec un calendrier.</div>
                </div>
                <div class="ag-gain-card ag-anim" data-anim="gain">
                    <div class="ag-gain-card__value">Chaque mois</div>
                    <div class="ag-gain-card__label">Suivi des positions</div>
                    <div class="ag-gain-card__desc">Vous voyez ce qui monte et ce qui descend. Personne ne peut garantir une place sur Google.</div>
                </div>
            </div>
        </div>
    </section>

    <section class="ag-parallax" style="background-image:url('<?php echo esc_url( get_stylesheet_directory_uri() . "/assets/images/cities/nantes-3.jpg" ); ?>');">
        <div class="ag-parallax__overlay"></div>
        <div class="ag-parallax__content ag-anim" data-anim="parallax-text">
            <p class="ag-parallax__quote">"Le meilleur endroit pour cacher un cadavre, c'est la page 2 de Google."</p>
        </div>
    </section>

    <section class="ag-section ag-section--marbre">
        <div class="ag-container">
            <div class="ag-sdetail">
                <div>
                    <span class="ag-tag ag-anim" data-anim="tag">En détail</span>
                    <h2 class="ag-section__title ag-anim" data-anim="title">Notre approche <em>SEO</em></h2>
                    <p class="ag-about__text ag-anim" data-anim="desc">Une stratégie SEO complète et sur-mesure qui combine technique, contenu et autorité.</p>
                    <ul class="ag-sdetail__checklist">
                        <li>Audit SEO technique complet</li>
                        <li>Recherche de mots-clés stratégiques</li>
                        <li>Optimisation on-page (titres, metas, structure)</li>
                        <li>Création de contenu optimisé</li>
                        <li>Netlinking et autorité de domaine</li>
                        <li>SEO local (Google My Business)</li>
                        <li>Reporting mensuel détaillé</li>
                    </ul>
                </div>
                <div class="ag-sdetail__visual ag-sdetail__visual--grid">
                    <div class="ag-sdetail__feat"><strong>Audit technique</strong><span>Complet</span></div>
                    <div class="ag-sdetail__feat"><strong>Mots-clés</strong><span>Stratégiques</span></div>
                    <div class="ag-sdetail__feat"><strong>Contenu</strong><span>Optimisé</span></div>
                    <div class="ag-sdetail__feat"><strong>Netlinking</strong><span>Autorité</span></div>
                    <div class="ag-sdetail__feat"><strong>SEO Local</strong><span>Google Maps</span></div>
                    <div class="ag-sdetail__feat"><strong>Reporting</strong><span>Mensuel</span></div>
                </div>
            </div>
        </div>
    </section>

    <section class="ag-section ag-section--or">
        <div class="ag-container">
            <div class="ag-client ag-anim" data-anim="card">
                <span class="ag-client__tag">Étude de cas</span>
                <h3 class="ag-client__title">L.A Environnement — SEO local structuré</h3>
                <p class="ag-client__text">Fiche LocalBusiness balisée : adresse exacte, zone couverte, horaires 7 j/7 et un canal « Intervention d'urgence » rattaché au numéro. Une page par prestation, chacune écrite pour une recherche précise, plus une page dédiée à l'urgence après tempête. Plan du site et robots.txt en place.</p>
                <div class="ag-client__stats">
                    <span class="ag-client__stat">Balisage LocalBusiness</span>
                    <span class="ag-client__stat">Une page par requête</span>
                    <span class="ag-client__stat">Urgences 24 h/24 déclarées</span>
                </div>
                <p class="ag-client__text" style="margin-top:14px;"><a href="<?php echo esc_url( home_url( '/realisation-elagage' ) ); ?>">Voir l'étude de cas complète →</a></p>
            </div>
        </div>
    </section>

    <?php get_template_part('template-parts/cta'); ?>
</main>

<!-- Detail exhaustif (livrables, process, tarifs, FAQ) -->
<?php if ( function_exists( 'ag_get_service_detail' ) ) { $GLOBALS['ag_service_detail'] = ag_get_service_detail( 'seo' ); get_template_part( 'template-parts/service-detail' ); } ?>

<!-- CTA audit gratuit (strategie funnel) -->
<?php get_template_part( 'template-parts/audit-cta' ); ?>

<?php get_footer(); ?>
