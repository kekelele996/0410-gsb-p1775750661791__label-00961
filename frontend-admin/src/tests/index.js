/**
 * 前端测试入口
 * 
 * 在浏览器控制台运行: window.runTests()
 */
import { createTestRunner } from '@/utils/test'
import apiTestSuite from './api.test'
import storeTestSuite from './store.test'
import utilsTestSuite from './utils.test'
import componentsTestSuite from './components.test'
import validationTestSuite from './validation.test'

const testSuites = [
  utilsTestSuite,
  validationTestSuite,
  componentsTestSuite,
  storeTestSuite,
  apiTestSuite,
]

export async function runTests() {
  const runner = createTestRunner()
  const success = await runner.run(testSuites)
  return success
}

// 运行单个测试套件
export async function runSuite(suiteName) {
  const suite = testSuites.find(s => s.name === suiteName)
  if (!suite) {
    console.error(`Test suite not found: ${suiteName}`)
    return false
  }
  const runner = createTestRunner()
  return await runner.run([suite])
}

// 挂载到window供控制台调用
if (typeof window !== 'undefined') {
  window.runTests = runTests
  window.runSuite = runSuite
  window.testSuites = testSuites.map(s => s.name)
}

export default { runTests, runSuite }
