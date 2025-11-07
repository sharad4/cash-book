
console.log("Hi page loaded");

$(document).ready(function() {
  $('#dataTable').DataTable({
    paging: true,
    searching: true,
    ordering: true,
    order: [[0, "asc"]],
    columnDefs: [
      { orderable: false, targets: 'no-sort' }
    ],
    pageLength: 10,
    dom: 'Bfrtip',
    buttons: [
      {
        extend: 'pdfHtml5',
        text: 'PDF',
        title: 'Report',
        exportOptions: { columns: ':visible:not(.no-export)' },
        orientation: 'landscape',
        pageSize: 'A4',
        customize: function (doc) {
          doc.styles.title = {
            alignment: 'center',
            fontSize: 14,
            bold: true
          };
        }
      },
      {
        extend: 'excelHtml5',
        text: 'Excel',
        exportOptions: { columns: ':visible:not(.no-export)' }
      },
      {
        extend: 'print',
        text: 'Print',
        autoPrint: true,
        exportOptions: { columns: ':visible:not(.no-export)' }
      }
    ]
  });
});


    
// Auto-hide messages after 5 seconds
var messages = document.querySelectorAll('.success-message, .error-message');
messages.forEach(function(message) {
    setTimeout(function() {
        message.style.opacity = '0';
        setTimeout(function() {
            message.style.display = 'none';

        }, 300);
    }, 5000);
});


// Sidebar dropdown logic
const dropdownToggles = document.querySelectorAll(".dropdown-toggle");

    dropdownToggles.forEach(toggle => {
        toggle.addEventListener("click", function (e) {
            e.stopPropagation();
            const parentLi = this.parentElement;

            document.querySelectorAll(".dropdown").forEach(drop => {
                if (drop !== parentLi) {
                    drop.classList.remove("active");
                }
            });

            parentLi.classList.toggle("active");
        });
    });

    document.addEventListener("click", function (e) {
        if (!e.target.closest(".dropdown")) {
            document.querySelectorAll(".dropdown").forEach(drop => {
                drop.classList.remove("active");
            });
        }
    });

