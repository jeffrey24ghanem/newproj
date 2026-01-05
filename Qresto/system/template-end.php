    </div> <!-- /.main-card -->
</div> <!-- /.container -->

<footer class="qresto-footer">
    <small>
        &copy; <?= date("Y") ?> Qresto. All rights reserved.
    </small>
</footer>

<script>
/* ===============================
   QRESTO PRIME UI INTERACTIONS
   =============================== */
document.addEventListener("DOMContentLoaded", () => {

    // Fade-in animation for cards
    const cards = document.querySelectorAll(".dashboard-card");
    cards.forEach((card, index) => {
        card.style.opacity = "0";
        card.style.transform = "translateY(20px)";
        setTimeout(() => {
            card.style.transition = "all 0.4s ease";
            card.style.opacity = "1";
            card.style.transform = "translateY(0)";
        }, index * 80);
    });

    // Button hover polish
    document.querySelectorAll(".btn").forEach(btn => {
        btn.addEventListener("mouseenter", () => {
            btn.style.transform = "translateY(-3px)";
        });
        btn.addEventListener("mouseleave", () => {
            btn.style.transform = "translateY(0)";
        });
    });

});
</script>

</body>
</html>
