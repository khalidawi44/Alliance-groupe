<?php
/**
 * Template Name: Service — Branding
 */
get_header();
?>

<main>
    <section class="ag-hero" style="min-height:60vh;">
        <div class="ag-hero__bg">
            <div class="ag-hero__orb ag-hero__orb--1"></div>
        </div>
        <div class="ag-hero__content">
            <span class="ag-tag ag-anim" data-anim="tag">Branding</span>
            <h1 class="ag-hero__title">
                <span class="ag-line">Une identité <em>mémorable</em></span>
                <span class="ag-line">qui inspire confiance</span>
            </h1>
            <p class="ag-hero__sub">Logo, charte graphique, direction artistique — une image de marque cohérente et impactante.</p>
        </div>
    </section>

    <section class="ag-section ag-section--graphite">
        <div class="ag-container">
            <span class="ag-tag ag-anim" data-anim="tag">Concrètement</span>
            <h2 class="ag-section__title ag-anim" data-anim="title">Ce que vous <em>recevez</em></h2>
            <div class="ag-gains__grid">
                <div class="ag-gain-card ag-anim" data-anim="gain">
                    <div class="ag-gain-card__value">3 pistes</div>
                    <div class="ag-gain-card__label">Vraiment différentes</div>
                    <div class="ag-gain-card__desc">Trois directions distinctes. Vous choisissez celle qui vous parle.</div>
                </div>
                <div class="ag-gain-card ag-anim" data-anim="gain">
                    <div class="ag-gain-card__value">4 à 6 semaines</div>
                    <div class="ag-gain-card__label">Du brief aux fichiers</div>
                    <div class="ag-gain-card__desc">Logo, couleurs, typographies, charte et modèles prêts à servir.</div>
                </div>
                <div class="ag-gain-card ag-anim" data-anim="gain">
                    <div class="ag-gain-card__value">100 %</div>
                    <div class="ag-gain-card__label">À vous</div>
                    <div class="ag-gain-card__desc">Les droits vous sont cédés à la livraison, sans redevance.</div>
                </div>
            </div>
        </div>
    </section>

    <section class="ag-parallax" style="background-image:url('<?php echo esc_url( get_stylesheet_directory_uri() . "/assets/images/cities/marrakech-2.jpg" ); ?>');">
        <div class="ag-parallax__overlay"></div>
        <div class="ag-parallax__content ag-anim" data-anim="parallax-text">
            <p class="ag-parallax__quote">"Votre marque est ce que les gens disent de vous quand vous n'êtes pas dans la pièce."</p>
        </div>
    </section>

    <section class="ag-section ag-section--marbre">
        <div class="ag-container">
            <div class="ag-sdetail">
                <div>
                    <span class="ag-tag ag-anim" data-anim="tag">En détail</span>
                    <h2 class="ag-section__title ag-anim" data-anim="title">Nos livrables <em>branding</em></h2>
                    <p class="ag-about__text ag-anim" data-anim="desc">Une identité visuelle complète qui reflète vos valeurs et vous différencie de la concurrence.</p>
                    <ul class="ag-sdetail__checklist">
                        <li>Création de logo et déclinaisons</li>
                        <li>Charte graphique complète</li>
                        <li>Palette de couleurs et typographies</li>
                        <li>Templates réseaux sociaux</li>
                        <li>Supports print (cartes de visite, flyers)</li>
                        <li>Guide de marque et tonalité</li>
                    </ul>
                </div>
                <div class="ag-sdetail__visual ag-sdetail__visual--grid">
                    <div class="ag-sdetail__feat"><strong>Logo</strong><span>+ déclinaisons</span></div>
                    <div class="ag-sdetail__feat"><strong>Charte</strong><span>Graphique</span></div>
                    <div class="ag-sdetail__feat"><strong>Typographies</strong><span>Sur-mesure</span></div>
                    <div class="ag-sdetail__feat"><strong>Réseaux</strong><span>Templates</span></div>
                    <div class="ag-sdetail__feat"><strong>Print</strong><span>Cartes, flyers</span></div>
                    <div class="ag-sdetail__feat"><strong>Brand book</strong><span>Guide complet</span></div>
                </div>
            </div>
        </div>
    </section>

    <section class="ag-section ag-section--or">
        <div class="ag-container">
            <div class="ag-client ag-anim" data-anim="card">
                <span class="ag-client__tag">Étude de cas</span>
                <h3 class="ag-client__title">Anna Photo — Identité visuelle premium</h3>
                <p class="ag-client__text">Création d'une identité visuelle élégante pour une photographe portraitiste. Logo, charte graphique et direction artistique du blog, cohérents avec son univers artistique.</p>
                <div class="ag-client__stats">
                    <span class="ag-client__stat">Logo + charte graphique</span>
                    <span class="ag-client__stat">Direction artistique du blog</span>
                    <span class="ag-client__stat">Univers cohérent</span>
                </div>
            </div>
        </div>
    </section>

    <?php get_template_part('template-parts/cta'); ?>
</main>

<!-- Detail exhaustif (livrables, process, tarifs, FAQ) -->
<?php if ( function_exists( 'ag_get_service_detail' ) ) { $GLOBALS['ag_service_detail'] = ag_get_service_detail( 'brand' ); get_template_part( 'template-parts/service-detail' ); } ?>

<!-- CTA audit gratuit (strategie funnel) -->
<?php get_template_part( 'template-parts/audit-cta' ); ?>

<?php get_footer(); ?>
