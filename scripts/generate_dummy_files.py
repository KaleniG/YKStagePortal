import os
import random
import argparse

# -------------------------------------------------------------
# Parse size strings such as 100MB, 1GB, 512KB
# -------------------------------------------------------------
def parse_size(size_str):
    size_str = size_str.strip().upper().replace(" ", "")
    units = {
        "B": 1,
        "K": 1024,
        "KB": 1024,
        "M": 1024**2,
        "MB": 1024**2,
        "G": 1024**3,
        "GB": 1024**3,
    }

    for unit in sorted(units.keys(), key=len, reverse=True):
        if size_str.endswith(unit):
            number = float(size_str[:-len(unit)])
            return int(number * units[unit])

    raise ValueError("Invalid size format. Examples: 100MB, 512KB, 1GB")

# -------------------------------------------------------------
# Generate shared duplicate blocks (global dedupe)
# -------------------------------------------------------------
def generate_shared_blocks(block_size, count):
    return [os.urandom(block_size) for _ in range(count)]

# -------------------------------------------------------------
# Write file with cross-file dedupe support
# ratio = % of blocks that will reference the shared blocks
# -------------------------------------------------------------
def write_dedup_file(path, size_bytes, ratio, shared_blocks):
    block_size = len(shared_blocks[0])
    total_blocks = size_bytes // block_size
    remainder = size_bytes % block_size

    with open(path, "wb") as f:
        for _ in range(total_blocks):

            if random.random() < ratio:
                # pick one shared block
                f.write(random.choice(shared_blocks))
            else:
                # unique random block
                f.write(os.urandom(block_size))

        if remainder > 0:
            f.write(os.urandom(remainder))

# -------------------------------------------------------------
# Main program
# -------------------------------------------------------------
def main():
    parser = argparse.ArgumentParser(description="Generate dummy files with shared deduplication blocks.")
    parser.add_argument("size", help="File size, e.g. 100MB, 512KB, 1GB")
    parser.add_argument("name", help="Base file name (without extension)")
    parser.add_argument("--blocks", type=int, default=1,
                        help="Number of shared duplicate blocks (default: 1)")
    parser.add_argument("--seed", type=int, default=None,
                        help="Random seed for reproducible tests")

    args = parser.parse_args()

    # Optional reproducibility
    if args.seed is not None:
        random.seed(args.seed)

    size_bytes = parse_size(args.size)
    block_size = 2 * 1024 * 1024  # 2 MB

    # Generate shared blocks used across ALL files
    shared_blocks = generate_shared_blocks(block_size, args.blocks)

    ratios = {
        "0pct": 0.00,
        "25pct": 0.25,
        "50pct": 0.50,
        "75pct": 0.75,
        "100pct": 1.00,
    }

    print(f"Generating files of size {size_bytes} bytes ({args.size})")
    print(f"Shared duplicate blocks: {args.blocks}")
    print()

    for label, ratio in ratios.items():
        filename = f"{args.name}_{label}.bin"
        print(f"-> Writing {filename:20s}  dedup={int(ratio*100)}%")

        write_dedup_file(filename, size_bytes, ratio, shared_blocks)

    print("\nAll files generated successfully.")

# -------------------------------------------------------------
if __name__ == "__main__":
    main()