<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$child_uri = get_stylesheet_directory_uri();
?>

<div class="mo_toc_panel">
    <?php // 移动端用户栏（HDFZ 自定义：统一到 /login） ?>
    <div class="mo-user-options">
        <?php if ( is_user_logged_in() ) {
            global $current_user;
            wp_get_current_user();
        ?>
            <div class="mo-avatar">
                <img alt="avatar" src="<?php echo esc_url( get_avatar_url( $current_user->ID, 64 ) ); ?>">
            </div>
            <div class="mo-user-menu">
                <div class="mo-user-name">
                    <span><?php echo esc_html( $current_user->display_name ); ?></span>
                </div>
                <div class="user-menu-option">
                    <?php if ( current_user_can( 'manage_options' ) ) : ?>
                        <a href="<?php echo esc_url( get_admin_url() ); ?>" target="_blank"><?php _e( 'Dashboard', 'sakurairo' ); ?></a>
                        <a href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>" target="_blank"><?php _e( 'New post', 'sakurairo' ); ?></a>
                    <?php endif; ?>
                    <a href="<?php echo esc_url( get_edit_profile_url( $current_user->ID ) ); ?>" target="_blank"><?php _e( 'Profile', 'sakurairo' ); ?></a>
                    <a href="<?php echo esc_url( wp_logout_url( home_url() ) ); ?>" target="_top" data-no-pjax><?php _e( 'Sign out', 'sakurairo' ); ?></a>
                </div>
            </div>
        <?php } else { ?>
            <div class="mo-avatar">
                <img alt="visitor" src="<?php echo esc_url( $child_uri . '/assets/images/avatar.png' ); ?>" width="64" height="64">
            </div>
        <?php } ?>
    </div>
    <?php // 目录区域 ?>
    <div class="mo_toc"></div>
</div>
