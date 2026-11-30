</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <img src="<?= asset('img/logo-light.png') ?>" alt="RaiseUp" width="150" height="145" loading="lazy">
                <p>A community-driven crowdfunding platform that helps passionate people fund the causes, ideas and creative projects they care about.</p>
            </div>
            <div>
                <h4>Explore</h4>
                <ul>
                    <li><a href="<?= url('campaigns.php') ?>">Discover campaigns</a></li>
                    <li><a href="<?= url('campaigns.php', ['sort' => 'trending']) ?>">Trending now</a></li>
                    <li><a href="<?= url('campaigns.php', ['sort' => 'closest']) ?>">Almost funded</a></li>
                </ul>
            </div>
            <div>
                <h4>Fundraise</h4>
                <ul>
                    <li><a href="<?= url('create-campaign.php') ?>">Start a campaign</a></li>
                    <li><a href="<?= url('index.php#how-it-works') ?>">How it works</a></li>
                    <li><a href="<?= url('index.php#about') ?>">About RaiseUp</a></li>
                </ul>
            </div>
            <div>
                <h4>Account</h4>
                <ul>
                    <?php if (is_logged_in()): ?>
                        <li><a href="<?= url('profile.php') ?>">My profile</a></li>
                        <li><a href="<?= url('settings.php') ?>">Settings</a></li>
                    <?php else: ?>
                        <li><a href="<?= url('login.php') ?>">Sign in</a></li>
                        <li><a href="<?= url('register.php') ?>">Create account</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> RaiseUp. A university project. Payments are simulated.</span>
            <span>Made with <span class="text-gradient">♥</span> for dreamers and doers.</span>
        </div>
    </div>
</footer>
</body>
</html>
