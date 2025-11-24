<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Pangasinan Evacuation Centers</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      margin: 20px;
      background: #f8f9fa;
      color: #333;
    }
    h1 {
      text-align: center;
      margin-bottom: 1rem;
    }
    .controls {
      display: flex;
      justify-content: space-between;
      margin-bottom: 1rem;
      flex-wrap: wrap;
      gap: 10px;
    }
    .controls input {
      flex: 1;
      padding: 8px;
      font-size: 1rem;
    }
    .grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      grid-auto-rows: auto;
      gap: 1rem;
    }
    .card {
      background: #fff;
      border-radius: 8px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
      overflow: hidden;
      display: flex;
      flex-direction: column;
    }
    .card img {
      width: 100%;
      height: 150px;
      object-fit: cover;
    }
    .card-body {
      padding: 0.75rem;
      flex: 1;
    }
    .card-body h2 {
      font-size: 1.1rem;
      margin: 0 0 0.5rem;
    }
    .card-body p {
      margin: 0.25rem 0;
      font-size: 0.9rem;
      color: #555;
    }
    .card-footer {
      padding: 0.75rem;
      text-align: right;
    }
    .card-footer button {
      background: #3f006b;
      color: #fff;
      border: none;
      padding: 0.5rem 1rem;
      border-radius: 4px;
      cursor: pointer;
    }
    .pagination {
      margin-top: 1rem;
      text-align: center;
    }
    .pagination button {
      margin: 0 5px;
      padding: 6px 12px;
      background: #fff;
      border: 1px solid #ccc;
      border-radius: 4px;
      cursor: pointer;
    }
    .pagination button:disabled {
      opacity: 0.5;
      cursor: default;
    }
  </style>
</head>
<body>

<a href="user_dashboard.php" 
   style="width: 100px; height: 30px; position: absolute; top: 20px; left: 20px; background-color: #007bff; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; font-weight: bold;">
   ← Back to Dashboard
</a>

  <h1>Pangasinan Evacuation Centers</h1>

  <div class="controls">
    <input type="text" id="filterInput" placeholder="Filter by barangay, city, or province…" />
  </div>

  <div id="grid" class="grid"></div>

  <div class="pagination">
    <button id="prevBtn">Prev</button>
    <span id="pageInfo"></span>
    <button id="nextBtn">Next</button>
  </div>

  <script>
    // Sample data; in real use, fetch from your API or server
    const evacCenters = [
      { name:"Tandoc Evacuation Center", photo:"https://i.imgur.com/3G7nmJC.jpg", barangay:"Tandoc", city:"San Carlos City", province:"Pangasinan" },
      { name:"Cadre Evacuation Center", photo:"https://i.imgur.com/4AiXzf8.jpg", barangay:"Cadre", city:"Bayambang", province:"Pangasinan" },
      { name:"Palaming Evacuation Center", photo:"https://i.imgur.com/7Q2A6IZ.jpg", barangay:"Palaming", city:"San Carlos City", province:"Pangasinan" },
      { name:"PSU Bayambang", photo:"https://i.imgur.com/g6a2C0L.jpg", barangay:"Zone VI", city:"Bayambang", province:"Pangasinan" },
      { name:"Ano Evacuation Center", photo:"https://i.imgur.com/pZ6jVgZ.jpg", barangay:"Ano", city:"San Carlos City", province:"Pangasinan" },
      { name:"Tayambani Evac Center", photo:"https://i.imgur.com/I5kK1dF.jpg", barangay:"Tayambani", city:"Bayambang", province:"Pangasinan" },
      { name:"Bugallon Evac Center", photo:"https://i.imgur.com/9ZjKCwR.jpg", barangay:"Pangapisan", city:"Bugallon", province:"Pangasinan" },
      { name:"Salasa Evac Center", photo:"https://i.imgur.com/XkY4EYF.jpg", barangay:"Salasa", city:"Bugallon", province:"Pangasinan" },
      { name:"Mapolopolo Evac Center", photo:"https://i.imgur.com/8wJ6pQn.jpg", barangay:"Mapolopolo Norte", city:"San Carlos City", province:"Pangasinan" },
      { name:"Mabalbalino Evac Center", photo:"https://i.imgur.com/t0S5hV5.jpg", barangay:"Mabalbalino", city:"Bayambang", province:"Pangasinan" }
      // …add more as needed…
    ];

    const itemsPerPage = 8;
    let currentPage = 1;
    let filtered = evacCenters.slice();

    const grid = document.getElementById('grid');
    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');
    const pageInfo = document.getElementById('pageInfo');
    const filterInput = document.getElementById('filterInput');

    function render() {
      grid.innerHTML = '';
      const start = (currentPage - 1) * itemsPerPage;
      const pageItems = filtered.slice(start, start + itemsPerPage);

      pageItems.forEach(evac => {
        const card = document.createElement('div');
        card.className = 'card';
        card.innerHTML = `
          <img src="${evac.photo}" alt="${evac.name}">
          <div class="card-body">
            <h2>${evac.name}</h2>
            <p><strong>Barangay:</strong> ${evac.barangay}</p>
            <p><strong>City:</strong> ${evac.city}</p>
            <p><strong>Province:</strong> ${evac.province}</p>
          </div>
          <div class="card-footer">
            <button>View</button>
          </div>
        `;
        grid.appendChild(card);
      });

      const totalPages = Math.ceil(filtered.length / itemsPerPage) || 1;
      pageInfo.textContent = `Page ${currentPage} of ${totalPages}`;
      prevBtn.disabled = currentPage === 1;
      nextBtn.disabled = currentPage === totalPages;
    }

    prevBtn.addEventListener('click', () => {
      if (currentPage > 1) currentPage--, render();
    });
    nextBtn.addEventListener('click', () => {
      const totalPages = Math.ceil(filtered.length / itemsPerPage);
      if (currentPage < totalPages) currentPage++, render();
    });

    filterInput.addEventListener('input', () => {
      const q = filterInput.value.trim().toLowerCase();
      filtered = evacCenters.filter(e =>
        e.barangay.toLowerCase().includes(q) ||
        e.city.toLowerCase().includes(q) ||
        e.province.toLowerCase().includes(q)
      );
      currentPage = 1;
      render();
    });

    // Initial render
    render();
  </script>
</body>
</html>
