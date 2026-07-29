</main>

<footer class="bg-dark-brand text-white-50 py-4 mt-auto">
    <div class="container">
        <div class="row gy-3">
            <div class="col-md-5">
                <h6 class="text-white fw-bold">
                    <i class="bi bi-building"></i> <?= e(SITE_NAME) ?>
                </h6>
                <p class="small mb-0">
                    An online hotel room booking system that lets guests check
                    availability, reserve rooms and pay online, while the hotel
                    manages rooms and bookings from a single admin panel.
                </p>
            </div>

            <div class="col-md-3">
                <h6 class="text-white fw-bold">Quick Links</h6>
                <ul class="list-unstyled small mb-0">
                    <li><a class="link-secondary text-decoration-none" href="index.php">Home</a></li>
                    <li><a class="link-secondary text-decoration-none" href="rooms.php">Rooms</a></li>
                    <li><a class="link-secondary text-decoration-none" href="my-bookings.php">My Bookings</a></li>
                </ul>
            </div>

            <div class="col-md-4">
                <h6 class="text-white fw-bold">Project Information</h6>
                <p class="small mb-0">
                    BCA Final Year Project (DCA3202)<br>
                    Centre for Distance and Online Education<br>
                    Manipal University Jaipur
                </p>
            </div>
        </div>

        <hr class="border-secondary my-3">

        <p class="small text-center mb-0">
            &copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>. Developed for academic purposes.
        </p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/main.js"></script>
</body>
</html>
