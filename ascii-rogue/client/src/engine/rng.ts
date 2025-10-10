export class XorShift32 {
  private state: number;
  constructor(seed: number) {
    // força 32 bits
    this.state = seed >>> 0 || 2463534242;
  }
  nextInt(): number {
    let x = this.state;
    x ^= (x << 13) >>> 0;
    x ^= (x >>> 17) >>> 0;
    x ^= (x << 5) >>> 0;
    this.state = x >>> 0;
    return this.state;
  }
  nextFloat(): number {
    return (this.nextInt() >>> 0) / 0xffffffff;
  }
}