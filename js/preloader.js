// Preloader functionality
window.addEventListener("load", function () {
  var preloader = document.getElementById("preloader");
  if (preloader) preloader.style.display = "none";
  var mainContent = document.getElementById("mainContent");
  if (mainContent) mainContent.style.display = "block";
});