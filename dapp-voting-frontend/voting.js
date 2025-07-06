// 合约地址（替换为你的 Hardhat 部署地址）
const CONTRACT_ADDRESS = "0x5FbDB2315678afecb367f032d93F642f64180aa3";

// 合约 ABI（简化版）
const CONTRACT_ABI = [
  {
    "inputs": [],
    "name": "getCandidates",
    "outputs": [
      {
        "components": [
          { "internalType": "uint256", "name": "id", "type": "uint256" },
          { "internalType": "string", "name": "name", "type": "string" },
          { "internalType": "uint256", "name": "voteCount", "type": "uint256" }
        ],
        "internalType": "struct Voting.Candidate[]",
        "name": "",
        "type": "tuple[]"
      }
    ],
    "stateMutability": "view",
    "type": "function"
  },
  {
    "inputs": [{ "internalType": "uint256", "name": "_id", "type": "uint256" }],
    "name": "vote",
    "outputs": [],
    "stateMutability": "nonpayable",
    "type": "function"
  }
];

// 获取合约对象
async function getContract() {
  if (!window.ethereum) {
    alert("请先安装 MetaMask");
    return null;
  }
  const provider = new ethers.providers.Web3Provider(window.ethereum);
  await provider.send("eth_requestAccounts", []);
  const signer = provider.getSigner();
  return new ethers.Contract(CONTRACT_ADDRESS, CONTRACT_ABI, signer);
}

async function loadCandidates() {
  const contract = await getContract();
  if (!contract) {
    console.log("合约未连接");
    return;
  }

  console.log("合约已连接:", contract);

  try {
    const candidates = await contract.getCandidates();
    console.log("获取的候选人列表:", candidates);

    const list = document.getElementById("candidates");
    list.innerHTML = "";
    candidates.forEach((c) => {
      const li = document.createElement("li");
      li.innerHTML = `${c.name} - ${c.voteCount.toString()} 
        <button onclick="vote(${c.id})">投票</button>`;
      list.appendChild(li);
    });
  } catch (err) {
    console.error("加载候选人失败:", err);
    alert("加载失败: " + err.message);
  }
}

// 投票
async function vote(id) {
  const contract = await getContract();
  if (!contract) return;
  try {
    const tx = await contract.vote(id);
    await tx.wait();
    alert("投票成功！");
    loadCandidates();
  } catch (err) {
    alert("投票失败: " + err.message);
  }
}
